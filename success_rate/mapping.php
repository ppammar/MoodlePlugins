<?php
require('../../config.php');
require_login();

use local_success_rate\form\mapping_form;

$courseid = required_param('courseid', PARAM_INT);
$context = context_course::instance($courseid);
require_capability('local/success_rate:manage', $context);

$PAGE->set_url(new moodle_url('/local/success_rate/mapping.php', ['courseid' => $courseid]));
$PAGE->set_context($context);
$PAGE->set_title(get_string('mapping', 'local_success_rate'));
$PAGE->set_heading(get_string('mapping', 'local_success_rate'));

$gradeitems = $DB->get_records_select('grade_items', "courseid = ? AND itemtype = 'mod' AND grademax > 0", [$courseid]);
$existing = $DB->get_record('local_success_rate_map', ['courseid' => $courseid]);

$defaultdata = (array)$existing;
$defaultdata['courseid'] = $courseid;

$form = new mapping_form(null, [$courseid, $gradeitems]);
$form->set_data($defaultdata);

if ($form->is_cancelled()) {
    redirect(new moodle_url('/course/view.php', ['id' => $courseid]));
} else if ($data = $form->get_data()) {
    $data->timemodified = time();
    if ($existing) {
        $data->id = $existing->id;
        $DB->update_record('local_success_rate_map', $data);
    } else {
        $data->timecreated = time();
        $DB->insert_record('local_success_rate_map', $data);
    }
    redirect(new moodle_url('/local/success_rate/index.php', ['courseid' => $courseid]), get_string('success'));
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('managemapping', 'local_success_rate'));
$form->display();
echo $OUTPUT->footer();
