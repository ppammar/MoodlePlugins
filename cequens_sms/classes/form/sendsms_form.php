<?php
namespace local_cequens_sms\form;

defined('MOODLE_INTERNAL') || die();

require_once("$CFG->libdir/formslib.php");

class sendsms_form extends \moodleform {
    public function definition() {
        global $DB;

        $mform = $this->_form;
        $courseid = $this->_customdata['courseid'];

        $mform->addElement('hidden', 'courseid', $courseid);
	$mform->setType('courseid', PARAM_INT);

        $enrolledusers = get_enrolled_users(\context_course::instance($courseid), '', 0, 'u.id, u.firstname, u.lastname');
        $options = [];

        foreach ($enrolledusers as $user) {
            $profilefield = $DB->get_record_sql("
                SELECT d.data
                FROM {user_info_data} d
                JOIN {user_info_field} f ON d.fieldid = f.id
                WHERE d.userid = :userid AND f.shortname = 'mobile_number'
            ", ['userid' => $user->id]);
            $mobile = $profilefield ? $profilefield->data : '';
            if (!empty($mobile)) {
                $options[$user->id] = fullname($user) . ' (' . $mobile . ')';
            }
        }

        if (empty($options)) {
            $options = ['' => get_string('noeligibleusers', 'local_cequens_sms')];
        }

        $mform->addElement('select', 'users', get_string('selectusers', 'local_cequens_sms'), $options);
        $mform->getElement('users')->setMultiple(true);
        $mform->addRule('users', null, 'required');

        $mform->addElement('textarea', 'message', get_string('message', 'local_cequens_sms'), 'wrap="virtual" rows="5" cols="50"');
        $mform->addRule('message', null, 'required', null, 'client');

        $this->add_action_buttons(true, get_string('sendsms', 'local_cequens_sms'));
    }
}
