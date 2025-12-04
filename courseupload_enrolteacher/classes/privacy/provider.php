<?php
namespace local_courseupload_enrolteacher\privacy;

defined('MOODLE_INTERNAL') || die();

/**
 * Privacy provider: this plugin stores no personal data beyond core logs.
 */
class provider implements \core_privacy\local\metadata\null_provider {

    public static function get_reason(): string {
        return 'privacy:metadata';
    }
}
