<?php
require_once('../../config.php');
require_once($CFG->libdir . '/excellib.class.php');

use local_success_rate\output\report_table;

$courseid = required_param('courseid', PARAM_INT);

require_login($courseid);
$context = context_course::instance($courseid);
require_capability('local/success_rate:view', $context);

$course = get_course($courseid);

// Reuse the same data builder used for the HTML report.
$table = new report_table($courseid);
$data = $table->get_data();
$rows = $data['rows'] ?? [];
$avg  = $data['averagerow'] ?? [];
$groupraw = $data['groupraw'] ?? '0%';
$groupexec = $data['groupexec'] ?? '0%';
$successrate = $data['successrate'] ?? '0%';

// Create workbook.
$filename = clean_filename('success_rate_' . $course->shortname . '.xlsx');
$workbook = new \MoodleExcelWorkbook('-');
$workbook->send($filename);
$worksheet = $workbook->add_worksheet('Success Rate');

$formatbold = $workbook->add_format(['bold' => 1]);

$row = 0;

// Header row (NO duplicated Knowledge acquired column).
$headers = [
    'User full name',                 // Col 0
    'Email address',                  // Col 1
    'Course Name',                    // Col 2
    'Course short name',              // Col 3
    'Course ID',                      // Col 4
    'Pre-Test Score (Raw)',           // Col 5
    'Pre-Test Percentage',            // Col 6
    'Post-Test Score (Raw)',          // Col 7
    'Post-Test Percentage',           // Col 8
    'Improvement Rate',               // Col 9
    'Knowledge acquired rate (executive)', // Col 10
];

foreach ($headers as $col => $header) {
    $worksheet->write($row, $col, $header, $formatbold);
}
$row++;

// Helper to strip '%' and cast to float (or return null for '-').
$strip_percent = function($value) {
    if ($value === null || $value === '' || $value === '-' ) {
        return null;
    }
    return (float)str_replace('%', '', $value);
};

// Data rows.
foreach ($rows as $r) {
    $worksheet->write($row, 0, $r['fullname']);
    $worksheet->write($row, 1, $r['email']);
    $worksheet->write($row, 2, $course->fullname);
    $worksheet->write($row, 3, $course->shortname);
    $worksheet->write($row, 4, $course->id);

    // Pre score / %
    $quiz1 = ($r['quiz1'] !== '-' ? (float)$r['quiz1'] : null);
    $quiz1pct = $strip_percent($r['quiz1percent'] ?? null);

    // Post score / %
    $quiz2 = ($r['quiz2'] !== '-' ? (float)$r['quiz2'] : null);
    $quiz2pct = $strip_percent($r['quiz2percent'] ?? null);

    $impr = $strip_percent($r['improvement'] ?? null);
    $exec = $strip_percent($r['executive'] ?? null);

    if ($quiz1 !== null) {
        $worksheet->write_number($row, 5, $quiz1);
    }
    if ($quiz1pct !== null) {
        $worksheet->write_number($row, 6, $quiz1pct);
    }
    if ($quiz2 !== null) {
        $worksheet->write_number($row, 7, $quiz2);
    }
    if ($quiz2pct !== null) {
        $worksheet->write_number($row, 8, $quiz2pct);
    }
    if ($impr !== null) {
        $worksheet->write_number($row, 9, $impr);
    }
    if ($exec !== null) {
        $worksheet->write_number($row, 10, $exec);
    }

    $row++;
}

// Overall average row (based on students who have both quizzes).
if (!empty($avg)) {
    $worksheet->write($row, 0, 'Overall average', $formatbold);

    $avgquiz1       = $avg['avg_quiz1']        ?? null;
    $avgquiz1pct    = $strip_percent($avg['avg_quiz1percent']   ?? null);
    $avgquiz2       = $avg['avg_quiz2']        ?? null;
    $avgquiz2pct    = $strip_percent($avg['avg_quiz2percent']   ?? null);
    $avgimpr        = $strip_percent($avg['avg_improvement']    ?? null);
    $avgexec        = $strip_percent($avg['avg_executive']      ?? null);

    if ($avgquiz1 !== null) {
        $worksheet->write_number($row, 5, (float)$avgquiz1, $formatbold);
    }
    if ($avgquiz1pct !== null) {
        $worksheet->write_number($row, 6, $avgquiz1pct, $formatbold);
    }
    if ($avgquiz2 !== null) {
        $worksheet->write_number($row, 7, (float)$avgquiz2, $formatbold);
    }
    if ($avgquiz2pct !== null) {
        $worksheet->write_number($row, 8, $avgquiz2pct, $formatbold);
    }
    if ($avgimpr !== null) {
        $worksheet->write_number($row, 9, $avgimpr, $formatbold);
    }
    if ($avgexec !== null) {
        $worksheet->write_number($row, 10, $avgexec, $formatbold);
    }

    $row++;
}

// KPI section.
$worksheet->write($row, 0, 'Knowledge acquisition rate (raw for the group)', $formatbold);
$worksheet->write($row, 1, $groupraw);
$row++;

$worksheet->write($row, 0, 'Group knowledge acquisition rate (executive)', $formatbold);
$worksheet->write($row, 1, $groupexec);
$row++;

$worksheet->write($row, 0, 'Success rate', $formatbold);
$worksheet->write($row, 1, $successrate);
$row++;

$workbook->close();
exit;

