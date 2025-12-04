<?php
namespace local_emailtemplate\event;

defined('MOODLE_INTERNAL') || die();

use local_emailtemplate\local\sender;

class observer {
    public static function user_created(\core\event\user_created $event): void {
        sender::maybe_send($event);
    }
    public static function user_enrolled(\core\event\user_enrolled $event): void {
        sender::maybe_send($event);
    }
    public static function user_enrolment_created(\core\event\user_enrolment_created $event): void {
        sender::maybe_send($event); // sender will normalise to the same template
    }
    public static function course_completed(\core\event\course_completed $event): void {
        sender::maybe_send($event);
    }
    public static function certificate_issued(\mod_certificate\event\certificate_issued $event): void {
        sender::maybe_send($event);
    }
}
