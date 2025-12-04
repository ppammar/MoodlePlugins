<?php
namespace local_courseupload_enrolteacher;

defined('MOODLE_INTERNAL') || die();

use local_courseupload_enrolteacher\local\enrol_service;

/**
 * Event observers for course create/update.
 * We queue course IDs and process them at shutdown, so custom fields are saved.
 */
class observer {

    /** @var array<int, array{courseid:int, userid:int}> */
    protected static $queue = [];

    /** @var bool */
    protected static $registered = false;

    public static function course_created(\core\event\course_created $event): void {
        self::queue_and_register($event);
    }

    public static function course_updated(\core\event\course_updated $event): void {
        self::queue_and_register($event);
    }

    protected static function queue_and_register(\core\event\base $event): void {
        if (!get_config('local_courseupload_enrolteacher', 'enabled')) {
            return;
        }
        $courseid = (int)$event->objectid;
        $userid = (int)$event->userid;

        // Deduplicate per request.
        self::$queue[$courseid] = ['courseid' => $courseid, 'userid' => $userid];

        // Register shutdown handler once per request.
        if (!self::$registered) {
            self::$registered = true;
            // Use PHP's shutdown hook; runs after request completes.
            register_shutdown_function(function() {
                observer::shutdown_process();
            });
        }
    }

    /**
     * Process all queued courses after request finishes.
     */
    public static function shutdown_process(): void {
        if (empty(self::$queue)) {
            return;
        }
        foreach (self::$queue as $item) {
            try {
                enrol_service::process_course($item['courseid'], $item['userid']);
            } catch (\Throwable $e) {
                debugging('local_courseupload_enrolteacher shutdown error: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
        self::$queue = [];
    }
}
