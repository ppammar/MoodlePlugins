<?php
namespace local_csat_report\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

class mapping_form extends \moodleform {

    public function definition() {
        global $DB;

        $mform = $this->_form;
        $cd = $this->_customdata ?? [];
        $courseid = (int)($cd['courseid'] ?? 0);

        // One hidden id, not per-question.
        $mform->addElement('hidden', 'id', $courseid);
        $mform->setType('id', PARAM_INT);

        // Get questions (cache or live scan).
        $questions = $DB->get_records('local_csat_qcache', ['courseid' => $courseid]);

        if (empty($questions)) {
            $questions = [];

            // Feedback (Likert/multichoicerated).
            if ($DB->get_manager()->table_exists('feedback_item')) {
                $sql = "SELECT fi.id AS questionid, 'feedback' AS source, COALESCE(fi.name, '') AS questionname
                          FROM {feedback} f
                          JOIN {feedback_item} fi ON fi.feedback = f.id
                         WHERE f.course = :courseid AND fi.typ = :typ";
                $frecs = $DB->get_records_sql($sql, ['courseid' => $courseid, 'typ' => 'multichoicerated']);
                $questions += $frecs;
            }

            // Questionnaire (rate/likert).
            if ($DB->get_manager()->table_exists('questionnaire_question')) {
                $sql = "SELECT qq.id AS questionid, 'questionnaire' AS source, COALESCE(qq.name, '') AS questionname
                          FROM {questionnaire} qn
                          JOIN {course_modules} cm ON cm.instance = qn.id
                          JOIN {modules} m ON m.id = cm.module AND m.name = 'questionnaire'
                          JOIN {questionnaire_survey} qs ON qs.id = qn.sid
                          JOIN {questionnaire_question} qq ON qq.surveyid = qs.id
                         WHERE cm.course = :courseid
                           AND (qq.type = 'rate' OR qq.type = 'likert')";
                $qrecs = $DB->get_records_sql($sql, ['courseid' => $courseid]);
                $questions += $qrecs;
            }
        }

        // Existing mappings (to pre-fill).
        $existing = [];
        foreach ($DB->get_records('local_csat_dimmap', ['courseid' => $courseid]) as $rec) {
            $qkey = $rec->source . '-' . $rec->questionid;
            $existing[$qkey] = $rec->dimensionid;
        }

        // Dimension options ('' is the "Choose..." placeholder).
        $dimoptions = [
            ''          => get_string('choose', 'local_csat_report'),
            'general'   => get_string('dimension_general', 'local_csat_report'),
            'trainer'   => get_string('dimension_trainer', 'local_csat_report'),
            'content'   => get_string('dimension_content', 'local_csat_report'),
            'platform'  => get_string('dimension_platform', 'local_csat_report'),
        ];

        if (empty($questions)) {
            $mform->addElement('static', 'noquestions', '', get_string('noquestionsfound', 'local_csat_report'));
            $this->add_action_buttons(true, get_string('savechanges'));
            // Disable the submit when there are no questions.
            if ($mform->elementExists('submitbutton')) {
                $mform->getElement('submitbutton')->updateAttributes([
                    'disabled' => 'disabled',
                    'aria-disabled' => 'true'
                ]);
            }
            return;
        }

        // Build a select for each question and make it required (not the '' option).
        foreach ($questions as $q) {
            $qkey = $q->source . '-' . $q->questionid;
            $label = '[' . format_string($q->source) . '] ' . format_string($q->questionname ?: (string)$q->questionid);
            $default = $existing[$qkey] ?? '';

            $name = "map[$qkey]";
            $mform->addElement('select', $name, $label, $dimoptions);
            $mform->setDefault($name, $default);

            // Client-side required + server-side enforced in validation().
            $mform->addRule($name, get_string('err_requiredselect', 'local_csat_report'), 'required', null, 'client');
        }

        $this->add_action_buttons(true, get_string('savechanges'));
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if (!empty($data['map']) && is_array($data['map'])) {
            foreach ($data['map'] as $qkey => $dimensionid) {
                if ($dimensionid === '' || $dimensionid === null) {
                    $errors["map[$qkey]"] = get_string('err_requiredselect', 'local_csat_report');
                }
            }
        }

        return $errors;
    }
}

