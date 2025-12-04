<?php
namespace local_cequens_sms;

defined('MOODLE_INTERNAL') || die();

class observer {
    public static function user_created($event) {
        if (!get_config('local_cequens_sms', 'enablereg')) return;
        $user = $event->get_record_snapshot('user', $event->objectid);
        helper::send_sms($user->id);
    }

    public static function user_enrolment_created($event) {
        if (!get_config('local_cequens_sms', 'enableenrol')) return;
        $user = $event->get_record_snapshot('user', $event->relateduserid);
        helper::send_sms($user->id, $event->courseid, 'Enrollment SMS triggered.');
    }

    public static function user_password_reset($event) {
        if (!get_config('local_cequens_sms', 'enablereset')) return;
        $user = $event->get_record_snapshot('user', $event->objectid);
        helper::send_sms($user->id, null, 'Password reset SMS triggered.');
    }
}
