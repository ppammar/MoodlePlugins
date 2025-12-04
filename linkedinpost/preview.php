<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Local preview of LinkedIn post content for a given course and language.
 *
 * @package    local_linkedinpost
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_login();

use local_linkedinpost\configloader;

global $DB, $COURSE, $CFG, $OUTPUT, $PAGE;

$courseid = optional_param('courseid', 0, PARAM_INT);
$lang     = optional_param('lang', current_language(), PARAM_RAW);

// Resolve course id if missing.
if (!$courseid && !empty($COURSE->id)) {
    $courseid = (int)$COURSE->id;
}
if (!$courseid) {
    print_error('nocourseid', 'error');
}

$course = $DB->get_record('course', ['id' => $courseid], 'id, fullname', MUST_EXIST);

// Require capability in course context.
require_capability('local/linkedinpost:post', context_course::instance($courseid));

// Build text + image using configloader.
$brandname = configloader::get_brandname();
$message   = configloader::get_message($courseid, $lang, format_string($course->fullname), $brandname);
$abspath   = configloader::get_image_abspath($courseid, $lang);

// Compute public URL for image under plugin directory (temporary method until file API is used).
$pluginroot = realpath(__DIR__); // /.../local/linkedinpost
$pluginurl  = $CFG->wwwroot . '/local/linkedinpost';
$imgurl     = '';
if ($abspath && file_exists($abspath)) {
    if (strpos($abspath, $pluginroot) === 0) {
        $rel = ltrim(str_replace($pluginroot, '', $abspath), DIRECTORY_SEPARATOR);
        $imgurl = $pluginurl . '/' . str_replace(DIRECTORY_SEPARATOR, '/', $rel);
    }
} else {
    debugging('Preview image not found for course ' . $courseid . ': ' . $abspath, DEBUG_DEVELOPER);
}

$dirrtl = (substr(strtolower($lang), 0, 2) === 'ar') ? 'rtl' : 'ltr';

$PAGE->set_url(new moodle_url('/local/linkedinpost/preview.php', ['courseid' => $courseid, 'lang' => $lang]));
$PAGE->set_context(context_course::instance($courseid));
$PAGE->set_pagelayout('report');

echo $OUTPUT->header();
echo html_writer::tag('h3', get_string('previewtitle', 'local_linkedinpost'));

echo html_writer::div(get_string('previewnote', 'local_linkedinpost'), 'alert alert-info');

// Language/course info.
echo html_writer::div(
    get_string('previewcourse', 'local_linkedinpost', format_string($course->fullname)) .
    ' · ' .
    get_string('previewlang', 'local_linkedinpost', s($lang)),
    'small text-muted mb-3'
);

// Show image if found.
if ($imgurl) {
    echo html_writer::div(
        html_writer::empty_tag('img', [
            'src' => $imgurl,
            'alt' => 'certificate image',
            'style' => 'max-width:480px;border:1px solid #ddd;border-radius:6px'
        ]),
        'mb-3'
    );
} else {
    echo $OUTPUT->notification(get_string('previewnoimage', 'local_linkedinpost'), 'notifyproblem');
}

// Show the resolved message in a textarea.
echo html_writer::start_div('', ['style' => 'max-width:700px']);
echo html_writer::tag('label', get_string('previewmessage', 'local_linkedinpost'), ['for' => 'li-msg']);
echo html_writer::tag('textarea', $message, [
    'id' => 'li-msg',
    'class' => 'form-control',
    'rows' => 10,
    'style' => "direction:$dirrtl"
]);
echo html_writer::end_div();

// Copy button JavaScript.
$copyjs = <<<JS
<script>
function copyLIMsg() {
    const t = document.getElementById('li-msg');
    t.select();
    t.setSelectionRange(0, 99999);
    document.execCommand('copy');
    alert('Copied!');
}
</script>
JS;

echo html_writer::tag('button', get_string('previewcopy', 'local_linkedinpost'), [
    'class' => 'btn btn-secondary mt-3',
    'onclick' => 'copyLIMsg()'
]);
echo $copyjs;

echo $OUTPUT->footer();
