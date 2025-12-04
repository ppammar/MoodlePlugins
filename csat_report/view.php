<?php
require('../../config.php');
require_once(__DIR__ . '/locallib.php');

$courseid = required_param('id', PARAM_INT);
$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);

require_login($courseid);
$context = context_course::instance($courseid);
require_capability('local/csat_report:view', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/csat_report/view.php', ['id' => $courseid]));
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('coursereporttitle', 'local_csat_report', $course->fullname));
$PAGE->set_heading(get_string('coursereporttitle', 'local_csat_report', $course->fullname));

$renderer = $PAGE->get_renderer('local_csat_report');

// --- Check if this course has mapped questions ---
$hasmapping = $DB->record_exists('local_csat_dimmap', ['courseid' => $courseid]);

// ---------------- Page output ----------------
echo $OUTPUT->header();

if (!$hasmapping) {
    // Friendly notice if no mapping exists.
    echo $OUTPUT->notification(get_string('nomappings', 'local_csat_report'), 'notifyproblem');
    echo $OUTPUT->footer();
    exit;
}

// --- Course-level stats ---
$calc = new \local_csat_report\csat_calculator();
$results = $calc->get_csat_data_for_course($courseid);

$sumS = (int)($results['satisfied'] ?? 0);
$sumN = (int)($results['neutral'] ?? 0);
$sumD = (int)($results['dissatisfied'] ?? 0);
$total = (int)($results['total'] ?? 0);
$csatpercent = $total ? round(($sumS / $total) * 100, 2) : 0;

// --- NEW: Compute total number of submissions (Samples) ---
$samples = 0;

// Feedback-based submissions
if ($DB->get_manager()->table_exists('feedback_completed')) {
    $samples += (int)$DB->get_field_sql("
        SELECT COUNT(DISTINCT fc.id)
          FROM {feedback_completed} fc
          JOIN {feedback} f ON f.id = fc.feedback
         WHERE f.course = :cid
    ", ['cid' => $courseid]);
}

// Questionnaire-based submissions (if used)
if ($DB->get_manager()->table_exists('questionnaire_response')) {
    $samples += (int)$DB->get_field_sql("
        SELECT COUNT(DISTINCT qr.id)
          FROM {questionnaire_response} qr
          JOIN {questionnaire} qn ON qn.sid = qr.survey_id
          JOIN {course_modules} cm ON cm.instance = qn.id
          JOIN {modules} m ON m.id = cm.module AND m.name = 'questionnaire'
         WHERE cm.course = :cid
    ", ['cid' => $courseid]);
}

// --- KPI cards ---
echo $renderer->overall_cards([
    'satisfied'   => $sumS,
    'neutral'     => $sumN,
    'dissatisfied'=> $sumD,
    'total'       => $total,
    'samples'     => $samples, // ￼ Added Samples
    'csatpercent' => $csatpercent,
]);

// --- Pie chart ---
echo $renderer->csat_pie($sumS, $sumN, $sumD, get_string('csatdistribution', 'local_csat_report'));

// --- Satisfaction breakdown summary tables ---
$breakdowns = [
    'general'  => local_csat_report_satisfactionbreakdown('general', [$courseid]),
    'platform' => local_csat_report_satisfactionbreakdown('platform', [$courseid]),
    'trainer'  => local_csat_report_satisfactionbreakdown('trainer', [$courseid]),
    'content'  => local_csat_report_satisfactionbreakdown('content', [$courseid]),
];
echo $renderer->dimension_summary_ui($breakdowns);

// --- Dimension-level bar chart + table ---
if ($DB->get_manager()->table_exists('local_csat_dimcache')) {
    $dimrows = $DB->get_records('local_csat_dimcache', ['courseid' => $courseid]);
    if (!empty($dimrows)) {
        echo $renderer->dimension_bar($dimrows, get_string('bydimension', 'local_csat_report'));
        echo $renderer->dimension_table($dimrows);
    }
}

echo $OUTPUT->footer();
