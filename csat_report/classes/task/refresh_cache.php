<?php
namespace local_csat_report\task;

defined('MOODLE_INTERNAL') || die();

class refresh_cache extends \core\task\scheduled_task {
    public function get_name() {
        return get_string('pluginname', 'local_csat_report') . ' - Cache Refresh';
    }

    public function execute() {
        global $DB;

        $calc  = new \local_csat_report\csat_calculator();
        $an    = new \local_csat_report\likert_analyzer();

        // All courses except the front page (id=1).
        $courses = $DB->get_records_select('course', 'id <> :siteid', ['siteid' => 1], 'id ASC', 'id,fullname');

        $trx = $DB->start_delegated_transaction();
        try {
            foreach ($courses as $course) {
                $courseid = (int)$course->id;

                // 🔹 NEW: Only process courses that have mappings in mdl_local_csat_dimmap.
                $hasmapping = $DB->record_exists('local_csat_dimmap', ['courseid' => $courseid]);
                if (!$hasmapping) {
                    continue; // Skip this course if no mapping exists.
                }

                // --- Course-level aggregate cache (mdl_local_csat_cache).
                $data = $calc->get_csat_data_for_course($courseid);
                if (!empty($data['total'])) {
                    $record = $DB->get_record('local_csat_cache', ['courseid' => $courseid], '*', IGNORE_MISSING) ?: (object)[];
                    $record->courseid     = $courseid;
                    $record->satisfied    = (int)$data['satisfied'];
                    $record->neutral      = (int)$data['neutral'];
                    $record->dissatisfied = (int)$data['dissatisfied'];
                    $record->total        = (int)$data['total'];
                    $record->csatpercent  = $data['total'] > 0 ? round(($data['satisfied'] / $data['total']) * 100, 2) : 0.00;
                    $record->timemodified = time();

                    if (!empty($record->id)) {
                        $DB->update_record('local_csat_cache', $record);
                    } else {
                        $DB->insert_record('local_csat_cache', $record);
                    }
                }

                // --- Per-question cache (mdl_local_csat_qcache).
                if ($DB->get_manager()->table_exists('local_csat_qcache')) {
                    $DB->delete_records('local_csat_qcache', ['courseid' => $courseid]);

                    // --- Feedback (Likert questions).
                    $frows = $an->feedback_averages($courseid);
                    $seen = [];

                    foreach ($frows as $r) {
                        $seen[$r['questionid']] = true;
                        $row = (object)[
                            'courseid'     => $courseid,
                            'source'       => 'feedback',
                            'questionid'   => (int)$r['questionid'],
                            'questionname' => (string)$r['questionname'],
                            'avgvalue'     => (float)$r['avgvalue'],
                            'responses'    => (int)$r['responses'],
                            'timemodified' => time(),
                        ];
                        $DB->insert_record('local_csat_qcache', $row);
                    }

                    // Insert placeholders for Likert questions with 0 responses.
                    $items = $DB->get_records('feedback_item', [
                        'feedback' => $courseid,
                        'typ'      => 'multichoicerated'
                    ]);

                    foreach ($items as $it) {
                        if (!isset($seen[$it->id])) {
                            $row = (object)[
                                'courseid'     => $courseid,
                                'source'       => 'feedback',
                                'questionid'   => (int)$it->id,
                                'questionname' => (string)$it->name,
                                'avgvalue'     => 0.0,
                                'responses'    => 0,
                                'timemodified' => time(),
                            ];
                            $DB->insert_record('local_csat_qcache', $row);
                        }
                    }

                    // --- Questionnaire.
                    if ($DB->get_manager()->table_exists('questionnaire')) {
                        $qrows = $an->questionnaire_averages($courseid);
                        foreach ($qrows as $r) {
                            $row = (object)[
                                'courseid'     => $courseid,
                                'source'       => 'questionnaire',
                                'questionid'   => (int)$r['questionid'],
                                'questionname' => (string)$r['questionname'],
                                'avgvalue'     => (float)$r['avgvalue'],
                                'responses'    => (int)$r['responses'],
                                'timemodified' => time(),
                            ];
                            $DB->insert_record('local_csat_qcache', $row);
                        }
                    }
                }

                // --- Dimension cache (mdl_local_csat_dimcache).
                if ($DB->get_manager()->table_exists('local_csat_dimcache')) {
                    $DB->delete_records('local_csat_dimcache', ['courseid' => $courseid]);

                    // Get dimension aggregates (calculator should group using mapping).
                    $dimrows = $calc->get_dimension_data_for_course($courseid);

                    foreach ($dimrows as $dimid => $r) {
                        $rec = (object)[
                            'courseid'     => $courseid,
                            'dimensionid'  => $dimid,
                            'satisfied'    => (int)($r['satisfied'] ?? 0),
                            'neutral'      => (int)($r['neutral'] ?? 0),
                            'dissatisfied' => (int)($r['dissatisfied'] ?? 0),
                            'total'        => (int)($r['total'] ?? 0),
                            'csatpercent'  => (float)($r['csatpercent'] ?? 0),
                            'timemodified' => time(),
                        ];
                        $DB->insert_record('local_csat_dimcache', $rec);
                    }
                }
            }

            $trx->allow_commit();
        } catch (\Throwable $e) {
            $trx->rollback($e);
        }

        return true;
    }
}
