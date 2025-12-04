<?php
namespace local_csat_report\form;

defined('MOODLE_INTERNAL') || die();

use moodleform;

require_once($CFG->libdir . '/formslib.php');

class filters_form extends moodleform {

    public function definition() {
        $mform = $this->_form;

        $mform->addElement('text', 'coursename', get_string('course', 'local_csat_report'));
        $mform->setType('coursename', PARAM_TEXT);

        $mform->addElement('text', 'categoryname', get_string('category', 'local_csat_report'));
        $mform->setType('categoryname', PARAM_TEXT);

        // Keep instructor as a plain text filter for compatibility.
        $mform->addElement('text', 'instructor', get_string('instructor', 'local_csat_report'));
        $mform->setType('instructor', PARAM_TEXT);

        $mform->addElement('date_selector', 'datefrom', get_string('daterange', 'local_csat_report') . ' (From)');
        $mform->addElement('date_selector', 'dateto', get_string('daterange', 'local_csat_report') . ' (To)');

        $mform->addElement('select', 'targetsector', get_string('targetsector', 'local_csat_report'), [
            '' => '-',
            'public' => get_string('public', 'local_csat_report'),
            'private' => get_string('private', 'local_csat_report')
        ]);
        $mform->setType('targetsector', PARAM_ALPHANUMEXT);

        $buttonarray = [];
        $buttonarray[] = $mform->createElement('submit', 'apply', get_string('applyfilters', 'local_csat_report'));
        $buttonarray[] = $mform->createElement('cancel', 'reset', get_string('resetfilters', 'local_csat_report'));
        $mform->addGroup($buttonarray, 'buttons', get_string('filters', 'local_csat_report'), [' '], false);
    }
}
