<?php
namespace local_cequens_sms\form;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir.'/formslib.php');

class bulk_sms_form extends \moodleform {
    public function definition() {
        $mform = $this->_form;

        // CSV file input
        $mform->addElement('filepicker', 'csvfile', get_string('csvfile', 'local_cequens_sms'), null, [
            'accepted_types' => ['.csv', 'text/csv', 'text/plain']
        ]);
        $mform->addRule('csvfile', null, 'required');

        // Message
        $mform->addElement('textarea', 'message', get_string('message', 'local_cequens_sms'), 'wrap="virtual" rows="6" cols="60"');
        $mform->addRule('message', null, 'required', null, 'client');

        // Help text
        $mform->addElement('static', 'csvhelp', '', get_string('csvhelp', 'local_cequens_sms'));

        $this->add_action_buttons(true, get_string('sendbulksms', 'local_cequens_sms'));
    }
}
