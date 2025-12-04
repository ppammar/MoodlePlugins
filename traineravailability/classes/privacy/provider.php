<?php
namespace local_traineravailability\privacy;

defined('MOODLE_INTERNAL') || die();

use core_privacy\local\metadata\collection;

class provider implements \core_privacy\local\metadata\provider {

    public static function get_metadata(collection $items): collection {
        $items->add_database_table(
            'local_traineravail_log',
            [
                'userid'  => 'privacy:metadata:userid',
                'courseid_target' => 'privacy:metadata:courseid_target',
                'courseid_conflict' => 'privacy:metadata:courseid_conflict',
                'actinguserid' => 'privacy:metadata:actinguserid',
                'mode' => 'privacy:metadata:mode',
                'result' => 'privacy:metadata:result',
                'eventsource' => 'privacy:metadata:eventsource',
                'enrolmethod' => 'privacy:metadata:enrolmethod',
                'message' => 'privacy:metadata:message'
            ],
            'privacy:metadata:local_traineravail_log'
        );

        return $items;
    }
}
