<?php
require('../../config.php');
require_once(__DIR__ . '/locallib.php');

require_login();
$context = context_system::instance();
require_capability('local/csat_report:view', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/csat_report/index.php'));
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('sitereporttitle', 'local_csat_report'));
$PAGE->set_heading(get_string('sitereporttitle', 'local_csat_report'));
$PAGE->requires->css('/local/csat_report/styles.css');

$renderer = $PAGE->get_renderer('local_csat_report');

// ---------------- Inputs ----------------
$categoryid = optional_param('categoryid', 0, PARAM_INT);
$q          = optional_param('q', '', PARAM_TEXT);
$department = optional_param('department', '', PARAM_RAW_TRIMMED);
$trainerid  = optional_param('trainerid', 0, PARAM_INT);
$shortname  = optional_param('shortname', '', PARAM_TEXT);

// --- Date filters (safe handling of array vs int) ---
$datefrom = 0;
$dateto   = 0;
if (isset($_REQUEST['datefrom']) && is_array($_REQUEST['datefrom'])) {
    $dfarr = optional_param_array('datefrom', [], PARAM_INT);
    $datefrom = make_timestamp(
        (int)($dfarr['year'] ?? 1970),
        (int)($dfarr['month'] ?? 1),
        (int)($dfarr['day'] ?? 1),
        (int)($dfarr['hour'] ?? 0),
        (int)($dfarr['minute'] ?? 0)
    );
} else {
    $datefrom = optional_param('datefrom', 0, PARAM_INT);
}

if (isset($_REQUEST['dateto']) && is_array($_REQUEST['dateto'])) {
    $dtarr = optional_param_array('dateto', [], PARAM_INT);
    $dateto = make_timestamp(
        (int)($dtarr['year'] ?? 1970),
        (int)($dtarr['month'] ?? 1),
        (int)($dtarr['day'] ?? 1),
        (int)($dtarr['hour'] ?? 23),
        (int)($dtarr['minute'] ?? 59)
    );
} else {
    $dateto = optional_param('dateto', 0, PARAM_INT);
}

$page     = max(0, optional_param('page', 0, PARAM_INT));
$perpage  = 30;
$download = optional_param('download', '', PARAM_ALPHA); // csv | excel | ''

// ---------------- Filter form ----------------
require_once(__DIR__ . '/classes/form/filter_form.php');
$mform = new \local_csat_report\form\filter_form(null, [
    'categoryid'        => $categoryid,
    'q'                 => $q,
    'shortname'         => $shortname,
    'department'        => $department,
    'departmentoptions' => local_csat_report_department_options(),
    'trainerid'         => $trainerid,
    'traineroptions'    => local_csat_report_trainer_options(),
    'datefrom'          => $datefrom,
    'dateto'            => $dateto,
]);

if ($mform->is_submitted() && $mform->is_validated()) {
    $data = $mform->get_data();
    redirect(new moodle_url('/local/csat_report/index.php', [
        'categoryid' => (int)($data->categoryid ?? 0),
        'q'          => (string)($data->q ?? ''),
        'shortname'  => (string)($data->shortname ?? ''),
        'department' => (string)($data->department ?? ''),
        'trainerid'  => (int)($data->trainerid ?? 0),
        'datefrom'   => (int)($data->datefrom ?? 0),
        'dateto'     => (int)($data->dateto ?? 0),
        'page'       => 0,
    ]));
}

// ---- Compute filtered set once ----
$filteredids = local_csat_report_filtered_courseids($categoryid, $q, $department, $datefrom, $dateto, $trainerid, $shortname);

// Restrict to only courses that have mappings.
$mappedids = [];
if (!empty($filteredids)) {
    [$insql, $inparams] = $DB->get_in_or_equal($filteredids, SQL_PARAMS_NAMED, 'cid');
    $mappedids = $DB->get_fieldset_sql("
        SELECT DISTINCT courseid
          FROM {local_csat_dimmap}
         WHERE courseid $insql
    ", $inparams);
}
$finalids = array_values(array_intersect($filteredids, $mappedids));
$totalcourses = count($finalids);

// ---------------- Build course rows (used for UI and export) ----------------
$rows = [];
if ($totalcourses > 0) {
    [$insql, $inparams] = $DB->get_in_or_equal($finalids, SQL_PARAMS_NAMED);
    $courses = $DB->get_records_select('course', "id $insql", $inparams, 'fullname ASC', 'id, fullname');

    $calc = new \local_csat_report\csat_calculator();
    $results = $calc->compute_site_csat($finalids, []);

    foreach ($courses as $c) {
        $r = $results[$c->id] ?? null;
        if (!$r) { continue; }
        $rows[] = [
            'coursename'   => format_string($c->fullname),
            'satisfied'    => (int)($r['satisfied'] ?? 0),
            'neutral'      => (int)($r['neutral'] ?? 0),
            'dissatisfied' => (int)($r['dissatisfied'] ?? 0),
            'total'        => (int)($r['total'] ?? 0),
            'csatpercent'  => (float)($r['csatpercent'] ?? 0),
            'courseurl'    => (new moodle_url('/local/csat_report/view.php', ['id' => $c->id]))->out(false),
        ];
    }
}

// ---------------- Compute overall KPIs ----------------
$sumS = $sumN = $sumD = $total = 0;
if (!empty($finalids)) {
    $calc2   = new \local_csat_report\csat_calculator();
    $results = $calc2->compute_site_csat($finalids, []);
    foreach ($results as $r) {
        $sumS += (int)($r['satisfied'] ?? 0);
        $sumN += (int)($r['neutral'] ?? 0);
        $sumD += (int)($r['dissatisfied'] ?? 0);
        $total += (int)($r['total'] ?? 0);
    }
}
$csatpercent = $total ? round(($sumS / $total) * 100, 2) : 0;

// --- Compute total number of submissions (Samples) ---
$samples = 0;
if (!empty($finalids)) {
    [$insql, $inparams] = $DB->get_in_or_equal($finalids, SQL_PARAMS_NAMED, 'cid');
    $samples = (int)$DB->get_field_sql("
        SELECT COUNT(DISTINCT fc.id)
          FROM {feedback_completed} fc
          JOIN {feedback} f ON f.id = fc.feedback
         WHERE f.course $insql
    ", $inparams);
}

// ---------------- Handle downloads (csv/excel) ----------------
// IMPORTANT: by the time we reach here, $finalids already reflects filters
if (!empty($download)) {
    require_once($CFG->libdir . '/csvlib.class.php');
    require_once($CFG->libdir . '/excellib.class.php');

    $dimensiondata = [];
    if (!empty($finalids)) {
        $dimensiondata = [
            get_string('dimension_general',  'local_csat_report') => local_csat_report_satisfactionbreakdown('general',  $finalids),
            get_string('dimension_platform', 'local_csat_report') => local_csat_report_satisfactionbreakdown('platform', $finalids),
            get_string('dimension_trainer',  'local_csat_report') => local_csat_report_satisfactionbreakdown('trainer',  $finalids),
            get_string('dimension_content',  'local_csat_report') => local_csat_report_satisfactionbreakdown('content',  $finalids),
        ];
    }

    $filename = 'csat_report_' . date('Ymd_His');

    if ($download === 'csv') {
        $export = new \csv_export_writer();
        $export->set_filename($filename);

        $export->add_data(['Overall CSAT KPIs']);
        $export->add_data(['Satisfied (4-5)', 'Neutral (3)', 'Dissatisfied (1-2)', 'Total', 'CSAT %']);
        $export->add_data([$sumS, $sumN, $sumD, $total, $csatpercent . '%']);
        $export->add_data([]);

        $export->add_data(['Satisfaction Breakdown by Dimension']);
        $export->add_data(['Dimension', 'Scored Points', 'Total Points', 'Submissions', 'Satisfaction Rate']);
        foreach ($dimensiondata as $label => $data) {
            $scored = $data['scoredpoints'] ?? ($data['scored'] ?? 0);
            $rate   = $data['satisfactionrate'] ?? ($data['rate'] ?? 0);
            $export->add_data([
                $label,
                $scored,
                $data['totalpoints'] ?? 0,
                $data['submissions'] ?? 0,
                $rate . '%'
            ]);
        }
        $export->add_data([]);

        $export->add_data(['Course-level CSAT']);
        $export->add_data(['Course', 'Satisfied', 'Neutral', 'Dissatisfied', 'Total', 'CSAT %']);
        foreach ($rows as $row) {
            $export->add_data([
                $row['coursename'],
                $row['satisfied'],
                $row['neutral'],
                $row['dissatisfied'],
                $row['total'],
                $row['csatpercent'],
            ]);
        }

        $export->download_file();
        exit;
    }

    if ($download === 'excel') {
        $workbook = new \MoodleExcelWorkbook("-");
        $workbook->send($filename . '.xls');

        // --- Sheet 1: Overall + Dimension + Course-level ---
        $sheet = $workbook->add_worksheet('CSAT');

        // Section 0: Overall KPIs
        $sheet->write(0, 0, 'Overall CSAT KPIs');
        $headers0 = ['Satisfied (4-5)', 'Neutral (3)', 'Dissatisfied (1-2)', 'Total', 'Samples', 'CSAT %'];
        $col = 0;
        foreach ($headers0 as $h) {
            $sheet->write(1, $col++, $h);
        }
        $sheet->write(2, 0, $sumS);
        $sheet->write(2, 1, $sumN);
        $sheet->write(2, 2, $sumD);
        $sheet->write(2, 3, $total);
        $sheet->write(2, 4, $samples);
        $sheet->write(2, 5, $csatpercent . '%');

        $rownum = 4;

        // Section 1: Dimension Breakdown
        $sheet->write($rownum, 0, 'Satisfaction Breakdown by Dimension');
        $rownum++;
        $headers1 = ['Dimension', 'Scored Points', 'Total Points', 'Submissions', 'Satisfaction Rate'];
        $col = 0;
        foreach ($headers1 as $h) {
            $sheet->write($rownum, $col++, $h);
        }
        $rownum++;
        foreach ($dimensiondata as $label => $data) {
            $scored = $data['scoredpoints'] ?? ($data['scored'] ?? 0);
            $rate   = $data['satisfactionrate'] ?? ($data['rate'] ?? 0);

            $col = 0;
            $sheet->write($rownum, $col++, $label);
            $sheet->write($rownum, $col++, $scored);
            $sheet->write($rownum, $col++, $data['totalpoints'] ?? 0);
            $sheet->write($rownum, $col++, $data['submissions'] ?? 0);
            $sheet->write($rownum, $col++, $rate . '%');
            $rownum++;
        }

        $rownum++;
        $sheet->write($rownum, 0, 'Course-level CSAT');
        $rownum++;
        $headers2 = ['Course', 'Satisfied', 'Neutral', 'Dissatisfied', 'Total', 'CSAT %'];
        $col = 0;
        foreach ($headers2 as $h) {
            $sheet->write($rownum, $col++, $h);
        }
        $rownum++;
        foreach ($rows as $row) {
            $col = 0;
            $sheet->write($rownum, $col++, $row['coursename']);
            $sheet->write($rownum, $col++, $row['satisfied']);
            $sheet->write($rownum, $col++, $row['neutral']);
            $sheet->write($rownum, $col++, $row['dissatisfied']);
            $sheet->write($rownum, $col++, $row['total']);
            $sheet->write($rownum, $col++, $row['csatpercent']);
            $rownum++;
        }

        // --- Sheet 2: Submissions (raw) ---
        $headers = local_csat_report_get_global_question_headers($finalids);
        $submissionrows = local_csat_report_get_submission_rows($finalids, $headers);

        if (!empty($submissionrows)) {
            $sheet2 = $workbook->add_worksheet('Submissions');

            // Fixed metadata columns.
            $fixedcols = [
                'Full Name', 'Full Name Arabic', 'Email Address', 'Date',
                'Teacher Name', 'Entity Type', 'Department Name', 'Mobile Number',
                'Course Full Name', 'Course Shortname', 'Course Start Date', 'Course End Date',
                'Tags', 'Contact Person', 'Program Type', 'Department', 'Course Type', 'Course Location'
            ];

            // Header row.
            $allheaders = array_merge($fixedcols, array_values($headers));
            foreach ($allheaders as $col => $h) {
                $sheet2->write(0, $col, $h);
            }

            // Rows.
            $r = 1;
            foreach ($submissionrows as $row) {
                $col = 0;
                foreach ($row as $val) {
                    $sheet2->write($r, $col, $val);
                    $col++;
                }
                $r++;
            }

            // Summary row: count of 4s and 5s per question
            $fixedcols_count = 18; // 18 fixed metadata columns
            $summary = array_fill(0, count($headers), 0);

            foreach ($submissionrows as $row) {
                for ($i = 0; $i < count($headers); $i++) {
                    $val = (int)($row[$fixedcols_count + $i] ?? 0);
                    if ($val >= 4) {
                        $summary[$i]++;
                    }
                }
            }

            $sheet2->write($r, 0, 'Count of 4s and 5s');
            for ($i = 0; $i < count($headers); $i++) {
                $sheet2->write($r, $fixedcols_count + $i, $summary[$i]);
            }
        }

        $workbook->close();
        exit;
    }
}

// ---------------- Normal Page Output ----------------
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('sitereporttitle', 'local_csat_report'));

$mform->set_data([
    'categoryid' => $categoryid,
    'q'          => $q,
    'shortname'  => $shortname,
    'department' => $department,
    'trainerid'  => $trainerid,
    'datefrom'   => $datefrom,
    'dateto'     => $dateto,
    'page'       => $page,
]);
$mform->display();

echo $renderer->overall_cards([
    'satisfied'   => $sumS,
    'neutral'     => $sumN,
    'dissatisfied'=> $sumD,
    'total'       => $total,
    'samples'     => $samples,
    'csatpercent' => $csatpercent,
]);

echo $renderer->csat_pie($sumS, $sumN, $sumD, get_string('csatdistribution', 'local_csat_report'));

if (!empty($finalids)) {
    $breakdowns = [
        'general'  => local_csat_report_satisfactionbreakdown('general',  $finalids),
        'platform' => local_csat_report_satisfactionbreakdown('platform', $finalids),
        'trainer'  => local_csat_report_satisfactionbreakdown('trainer',  $finalids),
        'content'  => local_csat_report_satisfactionbreakdown('content',  $finalids),
    ];
    echo $renderer->dimension_summary_ui($breakdowns);
}

$pagerows = array_slice($rows, $page * $perpage, $perpage);

echo $renderer->site_dashboard([
    'title'   => get_string('sitereporttitle', 'local_csat_report'),
    'hasrows' => !empty($pagerows),
    'rows'    => $pagerows,
    'baseurl' => $PAGE->url->out(false)
]);

// ----- Export buttons that PRESERVE FILTERS -----
$exportparams = [
    'categoryid' => $categoryid,
    'q'          => $q,
    'shortname'  => $shortname,
    'department' => $department,
    'trainerid'  => $trainerid,
    'datefrom'   => $datefrom,
    'dateto'     => $dateto,
];
$excelurl = new moodle_url('/local/csat_report/index.php', array_merge($exportparams, ['download' => 'excel']));
$csvurl   = new moodle_url('/local/csat_report/index.php', array_merge($exportparams, ['download' => 'csv']));

echo html_writer::start_div('mt-3');
echo html_writer::link($excelurl, get_string('export_xls', 'local_csat_report'), ['class' => 'btn btn-primary mr-2']);
echo html_writer::end_div();

echo $OUTPUT->paging_bar($totalcourses, $page, $perpage, $PAGE->url);
echo $OUTPUT->footer();
