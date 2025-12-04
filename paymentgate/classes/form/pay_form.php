<?php
namespace local_paymentgate\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

class pay_form extends \moodleform {
    public function definition() {
        $mform = $this->_form;
        $mform->addElement('static', 'summary',
            get_string('pay_summary', 'local_paymentgate'),
            get_string('pay_summary_desc', 'local_paymentgate')
        );
        $mform->addElement('hidden', 'sesskey', sesskey());
        $mform->setType('sesskey', PARAM_RAW);
        $mform->addElement('submit', 'paynow', get_string('btn_paynow', 'local_paymentgate'));
    }
}
