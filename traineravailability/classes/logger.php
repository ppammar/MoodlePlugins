<?php
namespace local_traineravailability;

defined('MOODLE_INTERNAL') || die();

class logger {

    public static function log_conflict(
        int $userid,
        int $courseid,
        array $conflicts,
        string $mode,
        string $result,
        string $eventsource,
        ?string $enrolmethod,
        ?int $actinguserid,
        ?\stdClass $a
    ): void {

        global $DB;

        $log = (object)[
            'timecreated'     => time(),
            'userid'          => $userid,
            'courseid_target' => $courseid,
            'courseid_conflict' => $conflicts[0]->id ?? null,
            'mode'            => $mode,
            'result'          => $result,
            'eventsource'     => $eventsource,
            'enrolmethod'     => $enrolmethod,
            'actinguserid'    => $actinguserid,
            'message'         => $a ? json_encode($a) : null
        ];

        $DB->insert_record('local_traineravail_log', $log);
    }
}
