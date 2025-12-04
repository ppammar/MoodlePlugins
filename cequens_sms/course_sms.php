<?php
require('../../config.php');
require_once($CFG->dirroot.'/local/cequens_sms/classes/form/sendsms_form.php');

require_login();

$courseid = optional_param('id', 0, PARAM_INT); // Get from URL if available
if (!$courseid) {
    $courseid = optional_param('courseid', 0, PARAM_INT); // Get from form if posted
}
if (!$courseid) {
    throw new moodle_exception('missingparameter', 'error', '', 'id');
}

$context = context_course::instance($courseid);
require_capability('moodle/course:update', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/cequens_sms/course_sms.php', ['id' => $courseid]));
$PAGE->set_title(get_string('pluginname', 'local_cequens_sms'));
$PAGE->set_heading(get_string('sendsms', 'local_cequens_sms'));

$mform = new \local_cequens_sms\form\sendsms_form(null, ['courseid' => $courseid]);

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/course/view.php', ['id' => $courseid]));
} else if ($data = $mform->get_data()) {
    foreach ($data->users as $userid) {
        \local_cequens_sms\helper::send_sms($userid, $courseid, $data->message);
    }
    redirect(new moodle_url('/course/view.php', ['id' => $courseid]), get_string('smssent', 'local_cequens_sms'));
}

echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();
