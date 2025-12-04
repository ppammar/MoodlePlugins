<?php
namespace local_traineravailability;

defined('MOODLE_INTERNAL') || die();

class conflict_analyser {

    /**
     * Returns courses where user is TEACHER (only teacher roles).
     */
    public static function get_user_trainer_courses(int $userid, array $trainerroles, int $excludeid): array {
        global $DB;

        if (empty($trainerroles)) {
            return [];
        }

        list($rolesql, $roleparams) = $DB->get_in_or_equal($trainerroles, SQL_PARAMS_NAMED, 'r');

        $params = [
            'userid' => $userid,
            'ctxcourse' => CONTEXT_COURSE,
            'excludeid' => $excludeid,
        ] + $roleparams;

        $sql = "SELECT c.*
                FROM {role_assignments} ra
                JOIN {context} ctx ON ctx.id = ra.contextid
                JOIN {course} c ON c.id = ctx.instanceid
               WHERE ra.userid = :userid
                 AND ra.roleid $rolesql
                 AND ctx.contextlevel = :ctxcourse
                 AND c.id <> :excludeid";

        return $DB->get_records_sql($sql, $params);
    }

    public static function find_conflicts(array $courses, time_window_provider $provider, \stdClass $target): array {
        $out = [];

        foreach ($courses as $course) {
            $w = $provider->get_course_timewindow($course);
            if (!$w) {
                continue;
            }
            if ($target->start <= $w->end && $target->end >= $w->start) {
                $out[] = $course;
            }
        }

        return $out;
    }
}

