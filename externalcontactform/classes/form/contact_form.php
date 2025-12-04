<?php
namespace local_externalcontactform\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

class contact_form extends \moodleform {
    public function definition() {
        $mform = $this->_form;
        $config = get_config('local_externalcontactform');

        // Basic fields.
        $mform->addElement('text', 'userfullname', get_string('field:name', 'local_externalcontactform'), ['size' => 50]);
        $mform->setType('userfullname', PARAM_TEXT);
        $mform->addRule('userfullname', null, 'required', null, 'client');

        $mform->addElement('text', 'userphone', get_string('field:mobile', 'local_externalcontactform'), ['size' => 30]);
        $mform->setType('userphone', PARAM_RAW_TRIMMED);
        $mform->addRule('userphone', null, 'required', null, 'client');

        $mform->addElement('text', 'useremail', get_string('field:email', 'local_externalcontactform'), ['size' => 50]);
        $mform->setType('useremail', PARAM_EMAIL);
        $mform->addRule('useremail', null, 'required', null, 'client');

        $mform->addElement('text', 'useriddisplay', get_string('field:id', 'local_externalcontactform'), ['size' => 30, 'readonly' => 'readonly']);
        $mform->setType('useriddisplay', PARAM_RAW_TRIMMED);

        // Enums.
        $beneficiaries = [
            'gov'        => get_string('beneficiary:gov', 'local_externalcontactform'),
            'private'    => get_string('beneficiary:private', 'local_externalcontactform'),
            'individual' => get_string('beneficiary:individual', 'local_externalcontactform'),
        ];
        $mform->addElement('select', 'beneficiarytype', get_string('field:beneficiarytype', 'local_externalcontactform'), $beneficiaries);
        $mform->addRule('beneficiarytype', null, 'required', null, 'client');

        $reqtypes = [
            'suggestion' => get_string('request:suggestion', 'local_externalcontactform'),
            'complaint'  => get_string('request:complaint', 'local_externalcontactform'),
            'inquiry'    => get_string('request:inquiry', 'local_externalcontactform'),
            'request'    => get_string('request:request', 'local_externalcontactform'),
        ];
        $mform->addElement('select', 'requesttype', get_string('field:requesttype', 'local_externalcontactform'), $reqtypes);
        $mform->addRule('requesttype', null, 'required', null, 'client');

        $mform->addElement('text', 'requesttitle', get_string('field:title', 'local_externalcontactform'), ['size' => 80]);
        $mform->setType('requesttitle', PARAM_TEXT);
        $mform->addRule('requesttitle', null, 'required', null, 'client');

        $mform->addElement('textarea', 'message', get_string('field:message', 'local_externalcontactform'), ['rows' => 8, 'cols' => 80]);
        $mform->setType('message', PARAM_TEXT);
        $mform->addRule('message', null, 'required', null, 'client');

        // Attachments: ONLY for logged-in non-guest users (guests have no draft area).
        $allowattachments = (isloggedin() && !isguestuser());
        if ($allowattachments) {
            $maxfiles = (int)($config->maxfiles ?? 3);
            $maxbytes = (int)($config->maxbytes ?? 10485760);
            $accepted = array_map('trim', explode(',', $config->acceptedtypes ?? '.pdf,.png,.jpg,.jpeg,.doc,.docx'));
            $fmopts = [
                'subdirs' => 0,
                'maxfiles' => $maxfiles,
                'maxbytes' => $maxbytes,
                'accepted_types' => $accepted
            ];
            $mform->addElement('filemanager', 'attachments', get_string('field:attachments', 'local_externalcontactform'), null, $fmopts);
        }

        // CAPTCHA: guests always; logged-in users based on setting.
        $needcaptcha = (isguestuser() || !isloggedin() || !empty($config->captcha_loggedin));
        if ($needcaptcha && self::recaptcha_available()) {
            $mform->addElement('recaptcha', 'recaptcha_element', get_string('field:captcha', 'local_externalcontactform'));
        }

        $this->add_action_buttons(true, get_string('send', 'local_externalcontactform'));
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if (!validate_email($data['useremail'])) {
            $errors['useremail'] = get_string('error:email', 'local_externalcontactform');
        }
        if (!preg_match('/^[0-9+\-\s]{6,20}$/', $data['userphone'])) {
            $errors['userphone'] = get_string('error:phone', 'local_externalcontactform');
        }
        if (!in_array($data['beneficiarytype'], ['gov','private','individual'])) {
            $errors['beneficiarytype'] = get_string('error:invalid', 'local_externalcontactform');
        }
        if (!in_array($data['requesttype'], ['suggestion','complaint','inquiry','request'])) {
            $errors['requesttype'] = get_string('error:invalid', 'local_externalcontactform');
        }
        return $errors;
    }

    protected static function recaptcha_available(): bool {
        global $CFG;
        $pairs = [
            ['recaptchapublickey', 'recaptchaprivatekey'],
            ['recaptcha_sitekey', 'recaptcha_secret'],
            ['recaptchav2sitekey', 'recaptchav2secretkey'],
        ];
        foreach ($pairs as [$pub, $sec]) {
            if (!empty($CFG->$pub) && !empty($CFG->$sec)) {
                return true;
            }
        }
        return false;
    }
}
