<?php
namespace local_paymentgate;

defined('MOODLE_INTERNAL') || die();

/**
 * Event observers for local_paymentgate.
 */
class observers {

    /**
     * On any enrolment creation (self or manual), instantly undo if user not paid.
     *
     * @param \core\event\user_enrolment_created $event
     * @return void
     */
    public static function user_enrolment_created(\core\event\user_enrolment_created $event): void {
        global $DB;

        $userid = (int)$event->relateduserid;
        if (!$userid) {
            return;
        }

        // Managers/support may bypass the paywall; if so, allow enrol.
        $sysctx = \context_system::instance();
        if (has_capability('local/paymentgate:bypass', $sysctx, $userid)) {
            return;
        }

        // If the user already paid, allow enrol.
        if (api::user_is_paid($userid)) {
            return;
        }

        // Fetch the user_enrolments row and enrol instance.
        $ueid = (int)$event->objectid;
        if (!$ueid) {
            return;
        }
        $ue = $DB->get_record('user_enrolments', ['id' => $ueid], '*', IGNORE_MISSING);
        if (!$ue) {
            return;
        }

        $enrolinstance = $DB->get_record('enrol', ['id' => $ue->enrolid], '*', IGNORE_MISSING);
        if (!$enrolinstance) {
            return;
        }

        // Unenrol the user right away.
        try {
            $plugin = enrol_get_plugin($enrolinstance->enrol);
            if ($plugin) {
                $plugin->unenrol_user($enrolinstance, $userid);
            }
        } catch (\Throwable $e) {
            debugging('local_paymentgate: failed to unenrol unpaid user: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }

        // Optionally: log an entry (status "failure" for audit trail).
        try {
            api::log_attempt($userid, (float)get_config('local_paymentgate', 'amount') ?? 0.0,
                (string)(get_config('local_paymentgate', 'currency') ?? 'SAR'),
                'failure',
                ['reason' => 'unenrolled_unpaid', 'enrol' => $enrolinstance->enrol, 'courseid' => $enrolinstance->courseid]
            );
        } catch (\Throwable $e) {
            // Silent.
        }
    }
}
