<?php
// local/csat_report/mapping.php
require('../../config.php');

$courseid = required_param('id', PARAM_INT);
$course   = get_course($courseid);

require_login($course);
$context = context_course::instance($courseid);
require_capability('local/csat_report:manage', $context);

$PAGE->set_context($context);
$PAGE->set_course($course);
$PAGE->set_pagelayout('incourse');
$PAGE->set_url(new moodle_url('/local/csat_report/mapping.php', ['id' => $courseid]));
$PAGE->set_title(get_string('mappingtitle', 'local_csat_report', format_string($course->fullname)));
$PAGE->set_heading(get_string('mappingtitle', 'local_csat_report', format_string($course->fullname)));

require_once(__DIR__ . '/classes/form/mapping_form.php');
require_once(__DIR__ . '/classes/form/copy_from_course_form.php');

global $DB, $OUTPUT;

/* ============================== helpers ============================== */

/**
 * Normalise a question name for cross-course matching (case/space insensitive).
 */
$normalize = static function(string $name): string {
    $n = \core_text::strtolower(trim(strip_tags($name)));
    return preg_replace('/\s+/u', ' ', $n ?? '');
};

/**
 * Get all eligible Likert-type questions in a course, keyed by (source|normalized name).
 * Returns: [ "feedback|<normname>" => (object){source, questionid, name}, ... ]
 */
$get_course_questions = function (int $cid) use ($DB, $normalize): array {
    $out = [];

    // Feedback (Likert / multichoicerated).
    if ($DB->get_manager()->table_exists('feedback_item')) {
        $sql = "SELECT fi.id AS qid, COALESCE(fi.name, '') AS qname
                  FROM {feedback} f
                  JOIN {feedback_item} fi ON fi.feedback = f.id
                 WHERE f.course = :cid AND fi.typ = :typ";
        $recs = $DB->get_records_sql($sql, ['cid' => $cid, 'typ' => 'multichoicerated']);
        foreach ($recs as $r) {
            $key = 'feedback|' . $normalize($r->qname ?: (string)$r->qid);
            $out[$key] = (object)[
                'source'     => 'feedback',
                'questionid' => (int)$r->qid,
                'name'       => $r->qname
            ];
        }
    }

    // Questionnaire (rate/likert).
    if ($DB->get_manager()->table_exists('questionnaire_question')) {
        $sql = "SELECT qq.id AS qid, COALESCE(qq.name, '') AS qname
                  FROM {questionnaire} qn
                  JOIN {course_modules} cm ON cm.instance = qn.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = 'questionnaire'
                  JOIN {questionnaire_survey} qs ON qs.id = qn.sid
                  JOIN {questionnaire_question} qq ON qq.surveyid = qs.id
                 WHERE cm.course = :cid
                   AND (qq.type = 'rate' OR qq.type = 'likert')";
        $recs = $DB->get_records_sql($sql, ['cid' => $cid]);
        foreach ($recs as $r) {
            $key = 'questionnaire|' . $normalize($r->qname ?: (string)$r->qid);
            $out[$key] = (object)[
                'source'     => 'questionnaire',
                'questionid' => (int)$r->qid,
                'name'       => $r->qname
            ];
        }
    }

    return $out;
};

/**
 * Build a map of a source course's mappings keyed by (source|normalized name) => dimensionid.
 */
$get_source_map_by_name = function (int $cid) use ($DB, $normalize): array {
    $map = [];

    $rows = $DB->get_records('local_csat_dimmap', ['courseid' => $cid]);
    if (!$rows) {
        return $map;
    }

    foreach ($rows as $r) {
        if ($r->source === 'feedback') {
            $sql = "SELECT fi.name AS qname
                      FROM {feedback_item} fi
                      JOIN {feedback} f ON f.id = fi.feedback
                     WHERE fi.id = :qid AND f.course = :cid";
            $qname = $DB->get_field_sql($sql, ['qid' => $r->questionid, 'cid' => $cid]);
        } else if ($r->source === 'questionnaire') {
            $sql = "SELECT qq.name AS qname
                      FROM {questionnaire_question} qq
                      JOIN {questionnaire_survey} qs ON qs.id = qq.surveyid
                      JOIN {questionnaire} qn ON qn.sid = qs.id
                      JOIN {course_modules} cm ON cm.instance = qn.id
                      JOIN {modules} m ON m.id = cm.module AND m.name = 'questionnaire'
                     WHERE cm.course = :cid AND qq.id = :qid";
            $qname = $DB->get_field_sql($sql, ['qid' => $r->questionid, 'cid' => $cid]);
        } else {
            continue;
        }

        if ($qname === false || $qname === null) {
            continue;
        }
        $key = $r->source . '|' . $normalize($qname ?: (string)$r->questionid);
        $map[$key] = $r->dimensionid;
    }

    return $map;
};

/* ================= build copy-candidates for the top form ================ */

$candidates = $DB->get_records_sql("
    SELECT c.id, c.shortname, c.fullname, COUNT(d.id) AS num
      FROM {course} c
      JOIN {local_csat_dimmap} d ON d.courseid = c.id
  GROUP BY c.id, c.shortname, c.fullname
  ORDER BY c.shortname, c.fullname
");

$options = ['' => get_string('choose', 'local_csat_report')];
foreach ($candidates as $c) {
    $cctx = context_course::instance($c->id);
    if (has_capability('local/csat_report:manage', $cctx) && (int)$c->id !== (int)$courseid) {
        $label = '[' . format_string($c->shortname) . '] ' . format_string($c->fullname) . ' (' . (int)$c->num . ')';
        $options[$c->id] = $label;
    }
}
$hascandidates = (count($options) > 1);

/* ============== detect target questions and mappings (flags) ============== */

$targetquestions    = $get_course_questions($courseid);
$targethasquestions = !empty($targetquestions);
$targethasmappings  = $DB->record_exists('local_csat_dimmap', ['courseid' => $courseid]);

/* ================================= forms ================================= */

$copyform = new \local_csat_report\form\copy_from_course_form(null, [
    'options'            => $options,
    'targetcourseid'     => $courseid,
    'freeze'             => $targethasmappings,   // show but frozen if mappings already exist
    'targethasquestions' => $targethasquestions,  // disable submit & show message if none
    'hascandidates'      => $hascandidates,       // disable submit if no sources exist
]);

$mform = new \local_csat_report\form\mapping_form(null, ['courseid' => $courseid]);

if ($copyform->is_cancelled() || $mform->is_cancelled()) {
    redirect(new moodle_url('/course/view.php', ['id' => $courseid]));
}

/* ==================== handle "copy from course" submit ==================== */
/* Only allowed when target has no mappings and (by form) has questions. */

if (!$targethasmappings && ($copydata = $copyform->get_data())) {
    require_sesskey();

    $sourcecourseid = (int)$copydata->sourcecourseid;

    $sourcemap = $get_source_map_by_name($sourcecourseid);  // (source|name) => dimensionid
    $timenow   = time();

    // Replace all mappings in the target with matched ones.
    $DB->delete_records('local_csat_dimmap', ['courseid' => $courseid]);

    $applied = 0;
    $skipped = 0;

    foreach ($targetquestions as $key => $q) {
        if (!array_key_exists($key, $sourcemap)) {
            $skipped++;
            continue;
        }
        $rec = (object)[
            'courseid'     => $courseid,
            'source'       => $q->source,
            'questionid'   => $q->questionid,        // target question id
            'dimensionid'  => $sourcemap[$key],      // copied dimension
            'timemodified' => $timenow,
        ];
        $DB->insert_record('local_csat_dimmap', $rec);
        $applied++;
    }

    $source = $DB->get_field('course', 'shortname', ['id' => $sourcecourseid], IGNORE_MISSING) ?: (string)$sourcecourseid;
    $a = (object)['applied' => $applied, 'skipped' => $skipped, 'source' => $source];

    redirect(
        new moodle_url('/local/csat_report/mapping.php', ['id' => $courseid]),
        get_string('copymappings_done', 'local_csat_report', $a),
        2,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

/* ======================= handle manual mapping submit ===================== */

if ($data = $mform->get_data()) {
    require_sesskey();

    // Replace old mappings for this course.
    $DB->delete_records('local_csat_dimmap', ['courseid' => $courseid]);

    foreach ($data->map ?? [] as $qkey => $dimensionid) {
        if (empty($dimensionid)) {
            continue;
        }
        // $qkey like "feedback-123" or "questionnaire-456".
        [$source, $questionid] = explode('-', $qkey, 2);
        $rec = (object)[
            'courseid'     => $courseid,
            'source'       => $source,
            'questionid'   => (int)$questionid,
            'dimensionid'  => $dimensionid,
            'timemodified' => time(),
        ];
        $DB->insert_record('local_csat_dimmap', $rec);
    }

    redirect(
        new moodle_url('/local/csat_report/mapping.php', ['id' => $courseid]),
        get_string('mappingsaved', 'local_csat_report')
    );
}

/* ================================= output ================================= */

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('mappingtitle', 'local_csat_report', format_string($course->fullname)), 2);

// --- Section 1: Copy from course (card) ---
echo html_writer::start_div('card mb-4 csat-card');
  echo html_writer::start_div('card-body');
    echo html_writer::tag('h3', get_string('section_copytitle', 'local_csat_report'), ['class' => 'card-title h5 mb-3']);
    echo html_writer::tag('p', get_string('section_copydesc', 'local_csat_report'), ['class' => 'text-muted']);
    $copyform->display();
  echo html_writer::end_div();
echo html_writer::end_div();

// --- Section 2: Manual mapping (card) ---
echo html_writer::start_div('card mb-4 csat-card');
  echo html_writer::start_div('card-body');
    echo html_writer::tag('h3', get_string('section_manualtitle', 'local_csat_report'), ['class' => 'card-title h5 mb-3']);
    echo html_writer::tag('p', get_string('section_manualdesc', 'local_csat_report'), ['class' => 'text-muted']);
    $mform->display();
  echo html_writer::end_div();
echo html_writer::end_div();

echo $OUTPUT->footer();
