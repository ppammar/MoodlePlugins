<?php
define('CLI_SCRIPT', true);
require_once(__DIR__ . '/../../../config.php');

// ✅ Use absolute Moodle path for libraries.
require_once($CFG->dirroot . '/calendar/lib.php');
require_once($CFG->dirroot . '/lib/moodlelib.php');
require_once($CFG->dirroot . '/lib/datalib.php');
require_once($CFG->dirroot . '/lib/accesslib.php');
global $DB;
// Run as admin
$admin = get_admin();
\core\session\manager::set_user($admin);

$courses = $DB->get_records_select(
    'course',
    'id > :siteid',
    ['siteid' => SITEID],
    'id ASC',
    'id, fullname, startdate, enddate'
);

foreach ($courses as $course) {
    echo "Course {$course->id}: {$course->fullname}\n";

    // Custom fields
    $description = get_custom_fields_description($course->id);

    // Remove old events
    $DB->delete_records('event', ['courseid' => $course->id, 'eventtype' => 'coursestart']);
    $DB->delete_records('event', ['courseid' => $course->id, 'eventtype' => 'courseend']);

    $ctx = context_course::instance($course->id);

    if (!empty($course->startdate)) {
        calendar_event::create([
            'name'        => 'Start of ' . $course->fullname,
            'description' => $description,
            'format'      => FORMAT_HTML,
            'courseid'    => $course->id,
            'userid'      => 0,
            'eventtype'   => 'coursestart',
            'timestart'   => (int)$course->startdate,
            'visible'     => 1,
            'context'     => $ctx,
        ]);
        echo "  ✅ start\n";
    }

    if (!empty($course->enddate)) {
        calendar_event::create([
            'name'        => 'End of ' . $course->fullname,
            'description' => $description,
            'format'      => FORMAT_HTML,
            'courseid'    => $course->id,
            'userid'      => 0,
            'eventtype'   => 'courseend',
            'timestart'   => (int)$course->enddate,
            'visible'     => 1,
            'context'     => $ctx,
        ]);
        echo "  ✅ end\n";
    }
}
echo "Done.\n";

function get_custom_fields_description(int $courseid): string {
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
