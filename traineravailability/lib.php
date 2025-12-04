<?php
defined('MOODLE_INTERNAL') || die();

/**
 * PRE-CHECK before assigning a role.
 * Called BEFORE Moodle writes role_assignments DB record.
 *
 * Only triggers for editingteacher and teacher roles.
 */
function local_traineravailability_pre_role_assign($userid, $roleid, context $context, $override = false) {
    global $CFG;

    if ($context->contextlevel != CONTEXT_COURSE) {
        return true;
    }

    require_once($CFG->dirroot . '/local/traineravailability/classes/manager.php');

    \local_traineravailability\manager::precheck_role_assignment(
        $userid,
        $roleid,
        $context
    );

    return true;
}

/**
 * PRE-CHECK before user is ENROLLED into a course
 * (only used when enrolment method immediately assigns teacher role).
 */
function local_traineravailability_pre_user_enrol($courseid, $userid, $enrolmethod) {
    global $CFG;

    require_once($CFG->dirroot . '/local/traineravailability/classes/manager.php');

    \local_traineravailability\manager::precheck_enrolment(
        $userid,
        $courseid,
        $enrolmethod
    );

    return true;
}

