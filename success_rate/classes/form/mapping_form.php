<?php
namespace local_success_rate\form;

defined('MOODLE_INTERNAL') || die();

require_once("$CFG->libdir/formslib.php");

class mapping_form extends \moodleform {
    public function definition() {
        global $DB;
        $mform = $this->_form;
        [$courseid, $gradeitems] = $this->_customdata;

        $quizoptions = [];
        foreach ($gradeitems as $item) {
            $quizoptions[$item->id] = $item->itemname . " (Max: " . $item->grademax . ")";
        }

        $mform->addElement('select', 'preitemid', get_string('prequiz', 'local_success_rate'), $quizoptions);
        $mform->setType('preitemid', PARAM_INT);

        $mform->addElement('select', 'postitemid', get_string('postquiz', 'local_success_rate'), $quizoptions);
        $mform->setType('postitemid', PARAM_INT);

        $mform->addElement('select', 'decimals', get_string('decimals', 'local_success_rate'), [0, 1, 2, 3, 4]);
        $mform->setDefault('decimals', 2);

        $mform->addElement('advcheckbox', 'allownegative', get_string('allownegative', 'local_success_rate'));
        $mform->setDefault('allownegative', 1);

        $mform->addElement('advcheckbox', 'hidden', get_string('hidden', 'local_success_rate'));
        $mform->setDefault('hidden', 1);

        $mform->addElement('hidden', 'courseid', $courseid);
        $mform->setType('courseid', PARAM_INT);

        $this->add_action_buttons(true, get_string('save', 'local_success_rate'));
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if ($data['preitemid'] == $data['postitemid']) {
            $errors['postitemid'] = get_string('error:samequiz', 'local_success_rate');
        }
        return $errors;
    }
}
