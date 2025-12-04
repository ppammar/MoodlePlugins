<?php
require(__DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/courseupload_enrolteacher:viewlogs', $context);

$limit = optional_param('limit', 100, PARAM_INT);
$limit = max(1, min(1000, $limit));

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/courseupload_enrolteacher/log.php', ['limit' => $limit]));
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('logpagetitle', 'local_courseupload_enrolteacher'));
$PAGE->set_heading(get_string('logpagetitle', 'local_courseupload_enrolteacher'));

echo $OUTPUT->header();

global $DB;

// Read from standard log store (must be enabled).
$params = [
    '\local_courseupload_enrolteacher\event\editingteacher_enrolled',
    'local_courseupload_enrolteacher',
];

$sql = "SELECT *
          FROM {logstore_standard_log}
         WHERE eventname = ? AND component = ?
      ORDER BY timecreated DESC";

$records = $DB->get_records_sql($sql, $params, 0, $limit);

$rows = [];
$coursecache = [];

foreach ($records as $rec) {
    $other = [];
    if (!empty($rec->other)) {
        $other = json_decode($rec->other, true) ?? [];
    }

    $courseid = (int)$rec->courseid ?: (int)$rec->objectid;

    if ($courseid && !isset($coursecache[$courseid])) {
        try {
            $c = get_course($courseid);
            $coursecache[$courseid] = [
                'id' => $courseid,
                'fullname' => format_string($c->fullname, true, ['context' => context_course::instance($courseid)]),
            ];
        } catch (Throwable $e) {
            $coursecache[$courseid] = ['id' => $courseid, 'fullname' => get_string('unknowncourse', 'local_courseupload_enrolteacher', $courseid)];
        }
    }

    $rows[] = [
        'time' => userdate($rec->timecreated),
        'courseid' => $courseid,
        'coursename' => $coursecache[$courseid]['fullname'] ?? '',
        'email' => s($other['email'] ?? ''),
        'role' => s($other['roleshortname'] ?? ''),
        'status' => s($other['status'] ?? 'unknown'),
        'reason' => s($other['reason'] ?? ''),
        'userid' => (int)$rec->relateduserid,
        'username' => s($other['username'] ?? ''),
    ];
}

$templatecontext = [
    'limit' => $limit,
    'rows' => $rows,
    'hasrows' => !empty($rows),
    'help' => get_string('loghelp', 'local_courseupload_enrolteacher'),
    'wwwroot' => $CFG->wwwroot,
];

echo $OUTPUT->render_from_template('local_courseupload_enrolteacher/log', $templatecontext);

echo $OUTPUT->footer();
