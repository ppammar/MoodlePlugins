<?php
require('../../config.php');
require_login();
require_capability('moodle/site:config', context_system::instance());

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/cequens_sms/view_logs.php'));
$PAGE->set_title(get_string('viewlogs', 'local_cequens_sms'));
$PAGE->set_heading(get_string('viewlogs', 'local_cequens_sms'));

echo $OUTPUT->header();

global $DB;
$logs = $DB->get_records('local_cequens_sms_logs', null, 'timecreated DESC');

echo html_writer::start_tag('table', ['class' => 'generaltable']);
echo html_writer::start_tag('tr');
echo html_writer::tag('th', get_string('user', 'local_cequens_sms'));
echo html_writer::tag('th', get_string('course', 'local_cequens_sms'));
echo html_writer::tag('th', get_string('phone', 'local_cequens_sms'));
echo html_writer::tag('th', get_string('messagecontent', 'local_cequens_sms'));
echo html_writer::tag('th', get_string('status', 'local_cequens_sms'));
echo html_writer::tag('th', get_string('time', 'local_cequens_sms'));
echo html_writer::end_tag('tr');

foreach ($logs as $log) {
    $user = $DB->get_record('user', ['id' => $log->userid]);
    $course = $log->courseid ? $DB->get_record('course', ['id' => $log->courseid]) : null;
    echo html_writer::start_tag('tr');
    echo html_writer::tag('td', fullname($user));
    echo html_writer::tag('td', $course ? format_string($course->fullname) : '-');
    echo html_writer::tag('td', s($log->phone));
    echo html_writer::tag('td', s($log->message));
    echo html_writer::tag('td', s($log->status));
    echo html_writer::tag('td', userdate($log->timecreated));
    echo html_writer::end_tag('tr');
}

echo html_writer::end_tag('table');
echo $OUTPUT->footer();
