<?php
// This file is part of Moodle - http://moodle.org/.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Core manager class for trainer availability.
 *
 * @package   local_traineravailability
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_traineravailability;

defined('MOODLE_INTERNAL') || die();

use core\notification;

/**
 * Manager for trainer availability checks.
 */
class manager {

    /** @var \stdClass|null */
    protected static ?\stdClass $config = null;

    /**
     * Get plugin config (cached).
     *
     * @return \stdClass
     */
    protected static function get_config(): \stdClass {
        if (self::$config === null) {
            self::$config = get_config('local_traineravailability');
        }
        return self::$config;
    }

    /**
     * Get trainer role IDs as defined in plugin settings.
     * Whatever roles admin selects in "Trainer roles" are treated as trainers.
     *
     * @return int[]
     */
    protected static function get_trainer_roleids(): array {
        $config = self::get_config();
        if (empty($config->trainerroles)) {
            return [];
        }
        $ids = array_map('trim', explode(',', $config->trainerroles));
        $ids = array_filter($ids, 'strlen');
        return array_map('intval', $ids);
    }

    /**
     * user_enrolment_created handler.
     *
     * We do not enforce anything here – the real business rule is: conflict
     * only matters when the user is TEACHER (trainer role), which is set on
     * role assignment. So this is currently a no-op.
     *
     * @param \core\event\user_enrolment_created $event
     * @return void
     */
    public static function handle_user_enrolment_created(\core\event\user_enrolment_created $event): void {
        $config = self::get_config();
        if (empty($config->enabled)) {
            return;
        }
        // No action – all enforcement is in handle_role_assigned().
        return;
    }

    /**
     * role_assigned handler.
     *
     * This is where we enforce trainer availability:
     *  - Only for roles listed in "Trainer roles" (plugin setting)
     *  - Only in course context
     *  - Restrict mode: remove the trainer role and show an error
     *  - Warn mode: keep the role and show a warning
     *
     * @param \core\event\role_assigned $event
     * @return void
     */
    public static function handle_role_assigned(\core\event\role_assigned $event): void {
        global $DB;

        $config = self::get_config();
        if (empty($config->enabled)) {
            return;
        }

        $trainerroles = self::get_trainer_roleids();
        if (empty($trainerroles)) {
            return;
        }

        // IMPORTANT FIX:
        // In role_assigned event, objectid = role_assignment.id, NOT roleid.
        // The actual role id is in $event->other['roleid'].
        $data = $event->get_data();
        $roleid = $data['other']['roleid'] ?? null;

        if (empty($roleid) || !in_array((int)$roleid, $trainerroles, true)) {
            // Not a trainer role -> ignore completely.
            return;
        }

        $context = $event->get_context();
        if ($context->contextlevel !== CONTEXT_COURSE) {
            // We only care about course-level trainer roles.
            return;
        }

        $courseid = $context->instanceid;
        $userid = $event->relateduserid;
        $actinguserid = $event->userid;

        // Fetch course.
        $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);

        // Build target time window (with buffer).
        $timeprovider = new time_window_provider($config);
        $targetwindow = $timeprovider->get_course_timewindow($course);

        if ($targetwindow === null) {
            // No time info for this course.
            $policy = $config->missingtimepolicy ?? 'allow';
            if ($policy === 'block') {
                // Remove the just-assigned trainer role to be safe.
                role_unassign($roleid, $userid, $context->id);

                $a = (object)[
                    'coursename' => format_string($course->fullname),
                ];
                $msg = get_string('error_missing_time_block', 'local_traineravailability', $a);
                notification::error($msg);
            }
            return;
        }

        // Find existing courses where user already has ANY trainer role.
        $existingcourses = conflict_analyser::get_user_trainer_courses(
            $userid,
            $trainerroles,
            $courseid
        );

        // Check for time overlaps.
        $conflicts = conflict_analyser::find_conflicts(
            $existingcourses,
            $timeprovider,
            $targetwindow
        );

        if (empty($conflicts)) {
            // No conflict -> keep role.
            return;
        }

        // Prepare message data.
        $user = \core_user::get_user($userid);
        $a = (object)[
            'username'   => fullname($user),
            'coursename' => format_string($course->fullname),
            'conflicts'  => implode(', ', array_map(
                static function(\stdClass $c): string {
                    return format_string($c->fullname);
                },
                $conflicts
            )),
            'buffer'     => (int)($config->bufferminutes ?? 0),
        ];

        $mode   = $config->mode ?? 'warn';
        $result = ($mode === 'restrict') ? 'blocked' : 'allowed';

        // Log the conflict if enabled.
        if (!empty($config->logconflicts)) {
            logger::log_conflict(
                $userid,
                $courseid,
                $conflicts,
                $mode,
                $result,
                'role_assigned',
                null,
                $actinguserid,
                $a
            );
        }

        if ($mode === 'restrict') {
            // Restrict mode: undo the trainer role and show error.
            role_unassign($roleid, $userid, $context->id);

            $errmsg = get_string('error_conflict_restrict', 'local_traineravailability', $a);
            notification::error($errmsg);
            return;
        }

        // Warn-only mode: allow role, but show yellow warning.
        if ($mode === 'warn') {
            $warnmsg = get_string('warn_conflict', 'local_traineravailability', $a);
            notification::warning($warnmsg);
        }
    }
}

