<?php
require_once(__DIR__ . '/../../config.php');
require_login();

use local_linkedinpost\configloader;

$courseid = optional_param('courseid', 0, PARAM_INT);
$lang = optional_param('lang', current_language(), PARAM_RAW);

if (!$courseid) {
    print_error('nocourseid', 'error');
}

$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);

$imgpath = configloader::get_image_abspath($courseid, $lang);

echo $OUTPUT->header();
echo html_writer::tag('h3', 'LinkedIn Image Debug');

echo html_writer::div('Course ID: ' . $courseid);
echo html_writer::div('Course Name: ' . format_string($course->fullname));
echo html_writer::div('Language: ' . s($lang));

if (file_exists($imgpath)) {
    echo html_writer::div('Resolved image path: ' . s($imgpath), 'alert alert-success');
    echo html_writer::empty_tag('img', [
        'src' => str_replace($CFG->dirroot, $CFG->wwwroot, $imgpath),
        'style' => 'max-width:400px;border:1px solid #ccc;margin-top:10px'
    ]);
} else {
    echo html_writer::div('Resolved image path: ' . s($imgpath), 'alert alert-danger');
    echo html_writer::div('⚠ File does not exist or is not readable.', 'alert alert-warning');
}

echo $OUTPUT->footer();

