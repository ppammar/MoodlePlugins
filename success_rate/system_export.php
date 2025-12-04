<?php
require('../../config.php');
require_once($CFG->libdir . '/excellib.class.php');

use local_success_rate\local\calculator;

require_login();
$context = context_system::instance();
require_capability('local/success_rate:viewall', $context);

global $DB;

// -----------------------------------------
// FILTERS (same as UI)
// -----------------------------------------
$categoryid = optional_param('categoryid', 0, PARAM_INT);
$search = trim(optional_param('search', '', PARAM_RAW));

// Load categories
$allcats = $DB->get_records('course_categories', null, 'sortorder ASC');

/**
 * Recursive: get all descendants
 */
function get_all_descendants($allcats, $parentid) {
    $result = [$parentid];
    foreach ($allcats as $cat) {
        if ((int)$cat->parent === (int)$parentid) {
            $result = array_merge($result, get_all_descendants($allcats, $cat->id));
        }
    }
    return $result;
}

$calc = new calculator();

// Get course mappings
$mappings = $DB->get_records('local_success_rate_map', null, 'courseid ASC');

$filtered = [];

// -----------------------------------------
// APPLY FILTERS
// -----------------------------------------
foreach ($mappings as $map) {

    $course = get_course($map->courseid);
    if (!$course) {
        continue;
    }

    // Category filter with descendants
    if ($categoryid != 0) {
        $allowed = get_all_descendants($allcats, $categoryid);
        if (!in_array($course->category, $allowed)) {
            continue;
        }
    }

    // Search filter
    if ($search !== '') {
        if (
            stripos($course->shortname, $search) === false &&
            stripos($course->fullname, $search) === false
        ) {
            continue;
        }
    }

    $filtered[] = $map;
}

// If no results match → export ALL (never empty)
if (empty($filtered)) {
    $filtered = $mappings;
}

// -----------------------------------------
// PREPARE EXCEL
// -----------------------------------------
$filename = clean_filename('system_success_rate.xlsx');
$workbook = new MoodleExcelWorkbook('-');
$workbook->send($filename);
$sheet = $workbook->add_worksheet('System Summary');

$bold = $workbook->add_format(['bold' => 1]);

// -----------------------------------------
// HEADER ROW
// -----------------------------------------
$headers = [
    'Course Name',
    'Short Name',
    'Category',
    'Students (Both Quizzes)',
    'Avg Pre Score',
    'Avg Pre %',
    'Avg Post Score',
    'Avg Post %',
    'Avg Improvement %',
    'Avg Executive %',
    'Success Rate %'
];

foreach ($headers as $col => $h) {
    $sheet->write(0, $col, $h, $bold);
}

$row = 1;

// -----------------------------------------
// DATA ROWS
// -----------------------------------------
foreach ($filtered as $map) {

    $m = $calc->compute_course_metrics($map->courseid);
    if (!$m) {
        continue;
    }

    $sheet->write($row, 0, $m['fullname']);
    $sheet->write($row, 1, $m['shortname']);
    $sheet->write($row, 2, $m['category']);

    $sheet->write($row, 3, $m['studentsboth']);

    $sheet->write($row, 4, $m['avg_pre_raw']);
    $sheet->write($row, 5, $m['avg_pre_percent']);

    $sheet->write($row, 6, $m['avg_post_raw']);
    $sheet->write($row, 7, $m['avg_post_percent']);

    $sheet->write($row, 8, $m['avg_improvement']);
    $sheet->write($row, 9, $m['avg_executive']);

    $sheet->write($row, 10, $m['success_rate']);

    $row++;
}
// -----------------------------------------
// APPEND FILTER SUMMARY (1–3 rows only)
// -----------------------------------------

$sheet->write($row + 1, 0, 'Filters:', $bold);
$filterrow = $row + 2;

// Category label
$catlabel = 'All Categories';
if ($categoryid != 0 && isset($allcats[$categoryid])) {
    $catlabel = $allcats[$categoryid]->name;
}
$sheet->write($filterrow, 0, 'Category: ');
$sheet->write($filterrow, 1, $catlabel);

$filterrow++;

// Search label
$searchlabel = ($search !== '') ? $search : ' -- ';
$sheet->write($filterrow, 0, 'Search: ');
$sheet->write($filterrow, 1, $searchlabel);
// -----------------------------------------
// FINISH
// -----------------------------------------
$workbook->close();
exit;

