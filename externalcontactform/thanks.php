<?php
require('../../config.php');

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/externalcontactform/thanks.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('thanks:title', 'local_externalcontactform'));
$PAGE->set_heading(get_string('thanks:title', 'local_externalcontactform'));

echo $OUTPUT->header();
echo $OUTPUT->notification(get_string('thanks:message', 'local_externalcontactform'), 'notifysuccess');
echo $OUTPUT->continue_button(new moodle_url('/'));
echo $OUTPUT->footer();
