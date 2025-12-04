<?php
require('../../config.php');
require_login();

$id = required_param('id', PARAM_INT);
$context = context_system::instance();
require_capability('local/externalcontactform:viewsubmissions', $context);

global $DB;

$submission = $DB->get_record('local_externalcontactform_subm', ['id' => $id], '*', MUST_EXIST);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/externalcontactform/view.php', ['id' => $id]));
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('view:title', 'local_externalcontactform'));
$PAGE->set_heading(get_string('view:title', 'local_externalcontactform'));

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($submission->requesttitle));

$display = [
    get_string('time') => userdate($submission->timecreated),
    get_string('field:name', 'local_externalcontactform') => s($submission->userfullname),
    get_string('field:email', 'local_externalcontactform') => s($submission->useremail),
    get_string('field:mobile', 'local_externalcontactform') => s($submission->userphone),
    get_string('field:id', 'local_externalcontactform') => s($submission->useriddisplay),
    get_string('field:beneficiarytype', 'local_externalcontactform') => s($submission->beneficiarytype),
    get_string('field:requesttype', 'local_externalcontactform') => s($submission->requesttype),
    get_string('field:title', 'local_externalcontactform') => s($submission->requesttitle),
    get_string('field:message', 'local_externalcontactform') => format_text(s($submission->message), FORMAT_PLAIN),
];

echo html_writer::start_tag('dl', ['class' => 'externalcontactform_view']);
foreach ($display as $k => $v) {
    echo html_writer::tag('dt', s($k));
    echo html_writer::tag('dd', $v);
}
echo html_writer::end_tag('dl');

// Attachments.
$fs = get_file_storage();
$files = $fs->get_area_files($PAGE->context->id, 'local_externalcontactform', 'submissionfiles', $submission->id, 'filename', false);
if (!empty($files)) {
    echo html_writer::tag('h3', get_string('field:attachments', 'local_externalcontactform'));
    echo html_writer::start_tag('ul');
    foreach ($files as $f) {
        $url = moodle_url::make_pluginfile_url(
            $f->get_contextid(), $f->get_component(), $f->get_filearea(),
            $f->get_itemid(), $f->get_filepath(), $f->get_filename(), true
        );
        echo html_writer::tag('li', html_writer::link($url, $f->get_filename(), ['target' => '_blank', 'rel' => 'noopener']));
    }
    echo html_writer::end_tag('ul');
}

echo $OUTPUT->single_button(new moodle_url('/local/externalcontactform/manage.php'), get_string('back'));
echo $OUTPUT->footer();
