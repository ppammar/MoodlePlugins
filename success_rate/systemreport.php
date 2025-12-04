<?php
require('../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->libdir . '/tablelib.php');

use local_success_rate\local\calculator;

require_login();
$context = context_system::instance();
require_capability('local/success_rate:viewall', $context);

admin_externalpage_setup('local_success_rate_systemreport');

$PAGE->set_url('/local/success_rate/systemreport.php');
$PAGE->set_title(get_string('systemreport', 'local_success_rate'));
$PAGE->set_heading(get_string('systemreport', 'local_success_rate'));
$PAGE->set_pagelayout('report');

echo $OUTPUT->header();

// ======================================================
// FILTERS (Category + Search)
// ======================================================
$categoryid = optional_param('categoryid', 0, PARAM_INT);
$search = trim(optional_param('search', '', PARAM_RAW));  // Course search

// Load all categories
$allcats = $DB->get_records('course_categories', null, 'sortorder ASC');

/**
 * Recursive category tree builder for dropdown
 */
function build_category_tree($allcats, $parent = 0, $level = 0) {
    $result = [];
    foreach ($allcats as $cat) {
        if ((int)$cat->parent === (int)$parent) {
            $result[] = [
                'id' => $cat->id,
                'name' => str_repeat('--', $level) . format_string($cat->name),
                'isselected' => false
            ];
            $children = build_category_tree($allcats, $cat->id, $level + 1);
            $result = array_merge($result, $children);
        }
    }
    return $result;
}

/**
 * NEW — Get all descendant categories (full tree)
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

// Build dropdown options
$categoryoptions = [];
$categoryoptions[] = [
    'id' => 0,
    'name' => get_string('allcategories', 'local_success_rate'),
    'isselected' => ($categoryid == 0)
];

$cats = build_category_tree($allcats);
foreach ($cats as $c) {
    $c['isselected'] = ($c['id'] == $categoryid);
    $categoryoptions[] = $c;
}

// Render filter template
echo $OUTPUT->render_from_template('local_success_rate/systemreport_filters', [
    'categoryoptions' => $categoryoptions,
    'searchvalue' => $search,
]);

// ======================================================
// FETCH COURSE MAPPINGS
// ======================================================
$calc = new calculator();
$mappings = $DB->get_records('local_success_rate_map', null, 'courseid ASC');

$filtered = [];

foreach ($mappings as $map) {
    $course = get_course($map->courseid);

    // -----------------------------------------
    // CATEGORY FILTER (supports children)
    // -----------------------------------------
    if ($categoryid != 0) {
        $allowed = get_all_descendants($allcats, $categoryid);
        if (!in_array($course->category, $allowed)) {
            continue;
        }
    }

    // -----------------------------------------
    // SEARCH FILTER
    // -----------------------------------------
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

// ======================================================
// FLEXIBLE TABLE (sortable + pagination)
// ======================================================
$table = new flexible_table('success_rate_system_table');

$columns = [
    'course', 'shortname', 'category',
    'studentsboth',
    'avgpre', 'avgprepct',
    'avgpost', 'avgpostpct',
    'avgimpr', 'avgexec',
    'successrate',
    'view'
];

$headers = [
    get_string('course'),
    get_string('shortname'),
    get_string('category'),
    get_string('studentsboth', 'local_success_rate'),
    get_string('avgprescore', 'local_success_rate'),
    get_string('avgprepercent', 'local_success_rate'),
    get_string('avgpostscore', 'local_success_rate'),
    get_string('avgpostpercent', 'local_success_rate'),
    get_string('avgimprovement', 'local_success_rate'),
    get_string('avgexecutive', 'local_success_rate'),
    get_string('successrate', 'local_success_rate'),
    get_string('viewcourse', 'local_success_rate')
];

$table->define_columns($columns);
$table->define_headers($headers);

$table->define_baseurl(
    new moodle_url('/local/success_rate/systemreport.php', [
        'categoryid' => $categoryid,
        'search'     => $search
    ])
);

$table->sortable(true, 'course', SORT_ASC);
$table->set_attribute('class', 'generaltable fullbordered');

$table->pageable(true);
$table->pagesize(30, count($filtered));

$table->setup();

// ======================================================
// POPULATE TABLE ROWS
// ======================================================
$start = $table->get_page_start();
$end = $start + $table->get_page_size();
$counter = 0;

foreach ($filtered as $map) {

    if ($counter < $start) { $counter++; continue; }
    if ($counter >= $end) { break; }
    $counter++;

    $m = $calc->compute_course_metrics($map->courseid);
    if (!$m) { continue; }

    // Green if positive, red if negative
    $color_impr = ($m['avg_improvement'] >= 0) ? 'greenval' : 'redval';
    $color_exec = ($m['avg_executive'] >= 0) ? 'greenval' : 'redval';

    $row = [];

    $row[] = $m['fullname'];
    $row[] = $m['shortname'];
    $row[] = $m['category'];
    $row[] = $m['studentsboth'];

    $row[] = $m['avg_pre_raw'];
    $row[] = $m['avg_pre_percent'] . '%';

    $row[] = $m['avg_post_raw'];
    $row[] = $m['avg_post_percent'] . '%';

    $row[] = html_writer::span($m['avg_improvement'] . '%', $color_impr);
    $row[] = html_writer::span($m['avg_executive'] . '%', $color_exec);

    $row[] = $m['success_rate'] . '%';

    $row[] = html_writer::link(
        new moodle_url('/local/success_rate/index.php', ['courseid' => $map->courseid]),
        get_string('viewcourse', 'local_success_rate')
    );

    $table->add_data($row);
}

$table->finish_output();

// ======================================================
// DOWNLOAD BUTTON (BOTTOM)
// ======================================================
$exporturl = new moodle_url('/local/success_rate/system_export.php', [
    'categoryid' => $categoryid,
    'search' => $search
]);

echo html_writer::div(
    html_writer::link(
        $exporturl,
        get_string('downloadsystemreport', 'local_success_rate'),
        ['class' => 'btn btn-primary']
    ),
    'systemreport-export-bottom'
);

echo $OUTPUT->footer();

