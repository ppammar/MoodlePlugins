<?php
namespace local_csat_report;

defined('MOODLE_INTERNAL') || die();

/**
 * Computes per-question Likert averages for Feedback & Questionnaire.
 * Uses Moodle SQL helpers for MySQL/Postgres portability.
 */
class likert_analyzer {

    /**
     * Feedback (core) – per-question averages for multichoicerated items.
     */
    public function feedback_averages(int $courseid): array {
        global $DB;

        $m = $DB->get_manager();
        if (
            !$m->table_exists('feedback') ||
            !$m->table_exists('feedback_item') ||
            !$m->table_exists('feedback_completed') ||
            !$m->table_exists('feedback_value')
        ) {
            return [];
        }

        $valexpr = $DB->sql_cast_char2real('fv.value');
        $sql = "
            SELECT
                fi.id AS questionid,
                " . $DB->sql_compare_text('fi.name') . " AS questionname,
                AVG($valexpr) AS avgvalue,
                COUNT(*) AS responses
            FROM {feedback} f
            JOIN {feedback_item} fi
              ON fi.feedback = f.id AND fi.typ = :rated
            JOIN {feedback_completed} fc
              ON fc.feedback = f.id
            JOIN {feedback_value} fv
              ON fv.completed = fc.id AND fv.item = fi.id
           WHERE f.course = :courseid
           GROUP BY fi.id, " . $DB->sql_compare_text('fi.name') . "
           ORDER BY fi.position ASC
        ";
        $params = ['rated' => 'multichoicerated', 'courseid' => $courseid];
        $records = $DB->get_records_sql($sql, $params);

        $out = [];
        foreach ($records as $r) {
            $name = trim((string)$r->questionname);
            if ($name === '') { $name = 'Q' . (int)$r->questionid; }
            $out[] = [
                'questionid'   => (int)$r->questionid,
                'questionname' => $name,
                'avgvalue'     => (float)$r->avgvalue,
                'responses'    => (int)$r->responses,
            ];
        }
        return $out;
    }

    /**
     * Questionnaire (plugin) – per-question averages for rate items.
     */
    public function questionnaire_averages(int $courseid): array {
        global $DB;

        $m = $DB->get_manager();
        if (
            !$m->table_exists('questionnaire') ||
            !$m->table_exists('questionnaire_question') ||
            !$m->table_exists('questionnaire_response_rank')
        ) {
            return [];
        }

        $valexpr = $DB->sql_cast_char2real('rr.rankvalue');
        $sql = "
            SELECT
                qq.id AS questionid,
                " . $DB->sql_compare_text('qq.name') . " AS questionname,
                AVG($valexpr) AS avgvalue,
                COUNT(*) AS responses
            FROM {questionnaire_question} qq
            JOIN {questionnaire} q
              ON qq.surveyid = q.id
            JOIN {questionnaire_response_rank} rr
              ON rr.question_id = qq.id
           WHERE q.course = :courseid
           GROUP BY qq.id, " . $DB->sql_compare_text('qq.name') . "
           ORDER BY qq.position ASC
        ";
        $records = $DB->get_records_sql($sql, ['courseid' => $courseid]);

        $out = [];
        foreach ($records as $r) {
            $name = trim((string)$r->questionname);
            if ($name === '') { $name = 'Q' . (int)$r->questionid; }
            $out[] = [
                'questionid'   => (int)$r->questionid,
                'questionname' => $name,
                'avgvalue'     => (float)$r->avgvalue,
                'responses'    => (int)$r->responses,
            ];
        }
        return $out;
    }

/**
 * Backward-compatible wrapper used by view.php.
 * Returns a merged list of per-question averages from Feedback and Questionnaire.
 *
 * Each row:
 *  - questionid (int)
 *  - questionname (string)
 *  - avgvalue (float)
 *  - responses (int)
 *  - source (string) 'feedback'|'questionnaire'
 */
public function per_question_averages(int $courseid): array {
    $out = [];

    // Feedback questions.
    $frows = $this->feedback_averages($courseid);
    foreach ($frows as $r) {
        $out[] = [
            'questionid'   => (int)$r['questionid'],
            'questionname' => (string)$r['questionname'],
            'avgvalue'     => (float)$r['avgvalue'],
            'responses'    => (int)$r['responses'],
            'source'       => 'feedback',
        ];
    }

    // Questionnaire questions (only if plugin/tables exist).
    $qrows = $this->questionnaire_averages($courseid);
    foreach ($qrows as $r) {
        $out[] = [
            'questionid'   => (int)$r['questionid'],
            'questionname' => (string)$r['questionname'],
            'avgvalue'     => (float)$r['avgvalue'],
            'responses'    => (int)$r['responses'],
            'source'       => 'questionnaire',
        ];
    }

    // Optional: sort by source then question name.
    usort($out, function($a, $b) {
        return [$a['source'], $a['questionname']] <=> [$b['source'], $b['questionname']];
    });

    return $out;
}


}
