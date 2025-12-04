<?php
namespace local_coursecalendarfilter;

use calendar_event;
use context_course;

defined('MOODLE_INTERNAL') || die();

class observer {
    public static function course_updated($event) {
        $courseid = $event->objectid ?? $event->other['courseid'] ?? null;
        if (!$courseid) {
            return;
        }
        self::create_course_events($courseid);
    }

    public static function create_course_events($courseid) {
        global $DB;

        $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);

        // Fetch custom fields
        $description = self::get_custom_fields_description($course->id);

        // Remove existing start/end events
        $DB->delete_records('event', ['courseid' => $courseid, 'eventtype' => 'coursestart']);
        $DB->delete_records('event', ['courseid' => $courseid, 'eventtype' => 'courseend']);

        $ctx = context_course::instance($courseid);

        if (!empty($course->startdate)) {
            calendar_event::create([
                'name'        => 'Start of ' . $course->fullname,
                'description' => $description,
                'format'      => FORMAT_HTML,
                'courseid'    => $courseid,
                'userid'      => 0,
                'eventtype'   => 'coursestart',
                'timestart'   => (int)$course->startdate,
                'visible'     => 1,
                'context'     => $ctx,
            ]);
        }

        if (!empty($course->enddate)) {
            calendar_event::create([
                'name'        => 'End of ' . $course->fullname,
                'description' => $description,
                'format'      => FORMAT_HTML,
                'courseid'    => $courseid,
                'userid'      => 0,
                'eventtype'   => 'courseend',
                'timestart'   => (int)$course->enddate,
                'visible'     => 1,
                'context'     => $ctx,
            ]);
        }
    }

    private static function get_custom_fields_description(int $courseid): string {
        $handler = \core_course\customfield\course_handler::create();
        $fields = $handler->get_instance_data($courseid);

        $location = '';
        $programkind = '';

        foreach ($fields as $data) {
            $shortname = $data->get_field()->get('shortname');
            if ($shortname === 'course_location') {
                $location = $data->get_value();
            }
            if ($shortname === 'training_program_kind') {
                $programkind = $data->get_value();
            }
        }

        $desc = '';
        if ($location) {
            $desc .= '<br><strong>Location:</strong> ' . format_string($location);
        }
        if ($programkind) {
            $desc .= '<br><strong>Program:</strong> ' . format_string($programkind);
        }
        return $desc;
    }
}
