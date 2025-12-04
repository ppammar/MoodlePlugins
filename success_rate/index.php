<?php
require_once('../../config.php');

use local_success_rate\output\report_table;

$courseid = required_param('courseid', PARAM_INT);

require_login($courseid);
$context = context_course::instance($courseid);
require_capability('moodle/course:view', $context);

$PAGE->set_url(new moodle_url('/local/success_rate/index.php', ['courseid' => $courseid]));
$PAGE->set_context($context);
$PAGE->set_title(get_string('successratereport', 'local_success_rate'));
$PAGE->set_heading(get_string('successratereport', 'local_success_rate'));
$PAGE->set_pagelayout('report');

echo $OUTPUT->header();

$course = get_course($courseid);
$table = new report_table($courseid);
$data = $table->get_data();
$downloadurl = new moodle_url('/local/success_rate/export.php', ['courseid' => $courseid]);

echo $OUTPUT->render_from_template('local_success_rate/report', [
    'rows' => $data['rows'],
    'averagerow' => $data['averagerow'],
    'coursename' => format_string($course->fullname),
    'groupraw' => $data['groupraw'] ?? '',
    'groupexec' => $data['groupexec'] ?? '',
    'successrate' => $data['successrate'] ?? '',
    'downloadurl' => $downloadurl
]);

echo $OUTPUT->footer();

