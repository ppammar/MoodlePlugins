<?php
namespace local_csat_report;

defined('MOODLE_INTERNAL') || die();

/**
 * Computes CSAT (Satisfied/Neutral/Dissatisfied) and totals from supported activities.
 */
class csat_calculator {

    /** @var \moodle_database */
    protected $db;

    /** @var bool */
    protected $enablefeedback;

    /** @var bool */
    protected $enablequestionnaire;

    public function __construct() {
        global $DB;
        $this->db = $DB;
        $this->enablefeedback = (bool) get_config('local_csat_report', 'enablefeedback');
        $this->enablequestionnaire = (bool) get_config('local_csat_report', 'enablequestionnaire');
    }

    /**
     * Compute S/N/D/Total for a course.
     */
    public function compute_course_csat(int $courseid, array $filters = []): array {
        $resultmap = $this->compute_site_csat([$courseid], $filters);
        return $resultmap[$courseid] ?? [
            'satisfied' => 0,
            'neutral' => 0,
            'dissatisfied' => 0,
            'total' => 0,
            'csatpercent' => 0.0,
        ];
    }

    /**
     * Compute S/N/D/Total for multiple courses.
     *
     * ✅ Now only counts mapped questions (from mdl_local_csat_dimmap).
     */
    public function compute_site_csat(array $courseids, array $filters = []): array {
        global $DB;

        if (empty($courseids)) {
            return [];
        }

        [$insql, $inparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED);

        // --- Load mappings for all courses.
        $maps = $DB->get_records_select('local_csat_dimmap', "courseid $insql", $inparams);
        if (empty($maps)) {
            return array_fill_keys($courseids, [
                'satisfied' => 0,
                'neutral' => 0,
                'dissatisfied' => 0,
                'total' => 0,
                'csatpercent' => 0.0,
            ]);
        }

        // Build map index.
        $mapindex = [];
        foreach ($maps as $m) {
            $key = $m->courseid . '-' . $m->source . '-' . $m->questionid;
            $mapindex[$key] = true;
        }

        $ratings = [];

        // --- Feedback.
        if ($this->enablefeedback && $this->feedback_installed()) {
            $sql = "
                SELECT fv.id AS uniqid,
                       f.course AS courseid,
                       fi.id AS qid,
                       CAST(fv.value AS SIGNED) AS rating
                  FROM {feedback} f
                  JOIN {feedback_item} fi ON fi.feedback = f.id AND fi.typ = 'multichoicerated'
                  JOIN {feedback_completed} fc ON fc.feedback = f.id
                  JOIN {feedback_value} fv ON fv.completed = fc.id AND fv.item = fi.id
                 WHERE f.course $insql
            ";
            $frows = $DB->get_records_sql($sql, $inparams);
            foreach ($frows as $r) {
                $key = $r->courseid . '-feedback-' . $r->qid;
                if (!isset($mapindex[$key])) {
                    continue; // skip unmapped
                }
                $ratings[] = (object)[
                    'courseid' => $r->courseid,
                    'rating'   => (int)$r->rating,
                ];
            }
        }

        // --- Questionnaire.
        if ($this->enablequestionnaire && $this->questionnaire_installed()) {
            $sql = "
                SELECT qrr.id AS uniqid,
                       cm.course AS courseid,
                       qq.id AS qid,
                       CAST(qrr.rankvalue AS SIGNED) AS rating
                  FROM {questionnaire} qn
                  JOIN {course_modules} cm ON cm.instance = qn.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = 'questionnaire'
                  JOIN {questionnaire_survey} qs ON qs.id = qn.sid
                  JOIN {questionnaire_question} qq ON qq.surveyid = qs.id
                  JOIN {questionnaire_response} qr ON qr.survey_id = qs.id
                  JOIN {questionnaire_response_rank} qrr
                       ON qrr.response_id = qr.id AND qrr.question_id = qq.id
                 WHERE cm.course $insql
            ";
            $qrows = $DB->get_records_sql($sql, $inparams);
            foreach ($qrows as $r) {
                $key = $r->courseid . '-questionnaire-' . $r->qid;
                if (!isset($mapindex[$key])) {
                    continue; // skip unmapped
                }
                $ratings[] = (object)[
                    'courseid' => $r->courseid,
                    'rating'   => (int)$r->rating,
                ];
            }
        }

        // --- Aggregate.
        $results = [];
        foreach ($ratings as $r) {
            $cid = $r->courseid;
            if (!isset($results[$cid])) {
                $results[$cid] = [
                    'satisfied' => 0,
                    'neutral' => 0,
                    'dissatisfied' => 0,
                    'total' => 0,
                    'csatpercent' => 0.0,
                ];
            }
            $val = $r->rating;
            if ($val >= 4) {
                $results[$cid]['satisfied']++;
            } else if ($val == 3) {
                $results[$cid]['neutral']++;
            } else if ($val > 0) {
                $results[$cid]['dissatisfied']++;
            }
            $results[$cid]['total']++;
        }

        foreach ($results as $cid => &$row) {
            $row['csatpercent'] = $row['total'] > 0 ? round(($row['satisfied'] / $row['total']) * 100, 2) : 0.0;
        }

        return $results;
    }

    protected function feedback_installed(): bool {
        return $this->db->get_manager()->table_exists('feedback');
    }

    protected function questionnaire_installed(): bool {
        return $this->db->get_manager()->table_exists('questionnaire');
    }

    /**
     * Old per-source methods (still used for breakdowns).
     */
    protected function compute_feedback_csat(int $courseid, array $filters): array {
        global $DB;

        $params = ['courseid' => $courseid, 'typ' => 'multichoicerated'];
        $sql = "SELECT CAST(fv.value AS SIGNED) AS rating
                  FROM {feedback} f
                  JOIN {feedback_item} fi ON fi.feedback = f.id AND fi.typ = :typ
                  JOIN {feedback_completed} fc ON fc.feedback = f.id
                  JOIN {feedback_value} fv ON fv.completed = fc.id AND fv.item = fi.id
                 WHERE f.course = :courseid";

        $ratings = $DB->get_fieldset_sql($sql, $params);

        $s = $n = $d = 0;
        foreach ($ratings as $val) {
            $val = (int)$val;
            if ($val >= 4) { $s++; }
            else if ($val === 3) { $n++; }
            else if ($val > 0) { $d++; }
        }
        return [$s, $n, $d];
    }

    protected function compute_questionnaire_csat(int $courseid, array $filters): array {
        global $DB;
        if (!$this->questionnaire_installed()) {
            return [0, 0, 0];
        }

        $sql = "SELECT CAST(qrr.rankvalue AS SIGNED) AS rating
                  FROM {questionnaire} qn
                  JOIN {course_modules} cm ON cm.instance = qn.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = 'questionnaire'
                  JOIN {questionnaire_survey} qs ON qs.id = qn.sid
                  JOIN {questionnaire_question} qq ON qq.surveyid = qs.id
                  JOIN {questionnaire_response} qr ON qr.survey_id = qs.id
                  JOIN {questionnaire_response_rank} qrr ON qrr.response_id = qr.id AND qrr.question_id = qq.id
                 WHERE cm.course = :courseid";

        $ratings = $DB->get_fieldset_sql($sql, ['courseid' => $courseid]);

        $s = $n = $d = 0;
        foreach ($ratings as $val) {
            $val = (int)$val;
            if ($val >= 4) { $s++; }
            else if ($val === 3) { $n++; }
            else if ($val > 0) { $d++; }
        }
        return [$s, $n, $d];
    }

    public function get_csat_data_for_course(int $courseid, array $filters = []): array {
        $resultmap = $this->compute_site_csat([$courseid], $filters);
        return $resultmap[$courseid] ?? [
            'satisfied' => 0,
            'neutral' => 0,
            'dissatisfied' => 0,
            'total' => 0,
            'csatpercent' => 0.0,
        ];
    }

    public function get_dimension_data_for_course(int $courseid, array $filters = []): array {
        global $DB;

        $dimrows = [];
        if (!$DB->get_manager()->table_exists('local_csat_dimmap')) {
            return [];
        }
        $mappings = $DB->get_records('local_csat_dimmap', ['courseid' => $courseid]);
        if (empty($mappings)) {
            return [];
        }

        $q2dim = [];
        foreach ($mappings as $m) {
            $q2dim[(int)$m->questionid] = $m->dimensionid;
        }

        if ($DB->get_manager()->table_exists('local_csat_qcache')) {
            $qrows = $DB->get_records('local_csat_qcache', ['courseid' => $courseid]);

            foreach ($qrows as $row) {
                $qid = (int)$row->questionid;
                if (!isset($q2dim[$qid])) {
                    continue;
                }
                $dimid = $q2dim[$qid];

                if (!isset($dimrows[$dimid])) {
                    $dimrows[$dimid] = [
                        'satisfied' => 0,
                        'neutral' => 0,
                        'dissatisfied' => 0,
                        'total' => 0,
                        'csatpercent' => 0.0,
                    ];
                }

                $responses = (int)$row->responses;
                if ($responses <= 0) {
                    continue;
                }

                $avg = (float)$row->avgvalue;
                if ($avg >= 3.5) {
                    $dimrows[$dimid]['satisfied'] += $responses;
                } else if (round($avg) === 3) {
                    $dimrows[$dimid]['neutral'] += $responses;
                } else {
                    $dimrows[$dimid]['dissatisfied'] += $responses;
                }
                $dimrows[$dimid]['total'] += $responses;
            }
        }

        foreach ($dimrows as $dimid => &$r) {
            $r['csatpercent'] = $r['total'] ? round(($r['satisfied'] / $r['total']) * 100, 2) : 0.0;
        }

        return $dimrows;
    }
}
