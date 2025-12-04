<?php
namespace local_csat_report\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

class copy_from_course_form extends \moodleform {

    public function definition() {
        $mform = $this->_form;
        $cd = $this->_customdata ?? [];

        // Provided by mapping.php.
        $options            = $cd['options'] ?? [];           // [courseid => label]
        $targetcourseid     = (int)($cd['targetcourseid'] ?? 0);
        $freeze             = !empty($cd['freeze']);          // Freeze entire form if target already has mappings.
        $targethasquestions = !empty($cd['targethasquestions']); // Whether target course has eligible Likert questions.
        $hascandidates      = !empty($cd['hascandidates']);   // Any source courses available to copy from?

        // Hidden target id.
        $mform->addElement('hidden', 'id', $targetcourseid);
        $mform->setType('id', PARAM_INT);

        // Optional frozen note (when target already has mappings).
        if ($freeze) {
            $mform->addElement('static', 'frozennote', '',
                get_string('copyform_frozen_note', 'local_csat_report'));
        }

        // Show the "no questions" message when target has none (to mirror the bottom panel).
        if (!$targethasquestions) {
            $mform->addElement('static', 'noquestions', '',
                get_string('noquestionsfound', 'local_csat_report'));
        }

        // Source course select (required).
        $mform->addElement('select', 'sourcecourseid',
            get_string('copyfromcourse', 'local_csat_report'), $options);
        $mform->addRule('sourcecourseid', get_string('err_requiredselect', 'local_csat_report'), 'required', null, 'client');

        // Submit only (no cancel).
        $this->add_action_buttons(false, get_string('mapquestions', 'local_csat_report'));

        // Conditions to disable submit:
        $disablesubmit = false;
        if ($freeze) {
            // If we freeze, disable submit too.
            $mform->hardFreeze();
            $disablesubmit = true;
        }
        if (!$targethasquestions || !$hascandidates) {
            $disablesubmit = true;
        }

        if ($disablesubmit && $mform->elementExists('submitbutton')) {
            $mform->getElement('submitbutton')->updateAttributes([
                'disabled' => 'disabled',
                'aria-disabled' => 'true'
            ]);
        }
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($data['sourcecourseid'])) {
            $errors['sourcecourseid'] = get_string('err_requiredselect', 'local_csat_report');
        } else if (!is_number($data['sourcecourseid'])) {
            $errors['sourcecourseid'] = get_string('invalidcourse', 'local_csat_report');
        } else if ((int)$data['sourcecourseid'] === (int)$data['id']) {
            $errors['sourcecourseid'] = get_string('cannotcopyfromsame', 'local_csat_report');
        }
        return $errors;
    }
}

