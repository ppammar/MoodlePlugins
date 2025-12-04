<?php
namespace local_coursecalendarfilter\task;

use core\task\scheduled_task;

/**
 * Scheduled task to sync course start and end events.
 */
class sync_course_events extends scheduled_task {

    /**
     * Task name shown in admin UI.
     */
    public function get_name(): string {
        return get_string('sync_course_events_task', 'local_coursecalendarfilter');
    }

    /**
     * Execute the scheduled task.
     */
    public function execute(): void {
        global $CFG;

        // Auto-detect Moodle root by walking up the directory tree until we find config.php.
        $dir = __DIR__;
        while ($dir !== '/' && !file_exists($dir . '/config.php')) {
            $dir = dirname($dir);
        }

        if (!file_exists($dir . '/config.php')) {
            mtrace("❌ Could not locate Moodle config.php — aborting.");
            return;
        }

        // Load Moodle configuration and environment.
        require_once($dir . '/config.php');

        // Optional: include CLI helpers.
        if (file_exists($CFG->dirroot . '/lib/clilib.php')) {
            require_once($CFG->dirroot . '/lib/clilib.php');
        }
	
        $script = $CFG->dirroot . '/local/coursecalendarfilter/cli/create_course_events.php';
        if (file_exists($script)) {
            require_once($script);
            mtrace('✅ Executed course start/end sync via scheduled task.');
        } else {
            mtrace("⚠️ Missing script: $script");
        }
    }
}

