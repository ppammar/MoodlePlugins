<?php
namespace local_emailtemplate\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir.'/formslib.php');

class edit_form extends \moodleform {
    public function definition() {
        $mform = $this->_form;
        [$template, $lang, $content, $eventchoices] = $this->_customdata;

        $mform->addElement('select', 'eventname', get_string('event', 'local_emailtemplate'), $eventchoices);
        $mform->addRule('eventname', null, 'required');
        if (!empty($template->id)) {
            $mform->freeze('eventname');
        }

        $langmenu = get_string_manager()->get_list_of_translations();
        $mform->addElement('select', 'lang', get_string('language', 'local_emailtemplate'), $langmenu);
        $mform->setDefault('lang', $lang ?? current_language());
        $mform->addRule('lang', null, 'required');

        $mform->addElement('advcheckbox', 'enabled', get_string('enabled', 'local_emailtemplate'));
        $mform->setDefault('enabled', !empty($template->enabled));

        $mform->addElement('advcheckbox', 'usefallback', get_string('usefallback', 'local_emailtemplate'));
        $mform->setDefault('usefallback', isset($template->usefallback) ? (int)$template->usefallback : 1);

        $mform->addElement('text', 'subject', get_string('subject', 'local_emailtemplate'), ['size' => 80]);
        $mform->setType('subject', PARAM_TEXT);
        $mform->addRule('subject', null, 'required');

        $mform->addElement('editor', 'body', get_string('body', 'local_emailtemplate'), null, [
            'maxfiles' => 0,
            'trusttext' => false,
            'subdirs' => 0,
            'context' => \context_system::instance()
        ]);
        $mform->addRule('body', null, 'required');

        $this->add_action_buttons(true, get_string('savechanges'));
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
    }

    public function set_defaults($template, $lang, $content) {
        $data = new \stdClass();
        $data->id = $template->id ?? 0;
        $data->eventname = $template->eventname ?? '';
        $data->enabled = $template->enabled ?? 1;
        $data->usefallback = $template->usefallback ?? 1;
        $data->lang = $lang ?? current_language();
        $data->subject = $content->subject ?? '';
        $data->body = ['text' => $content->body ?? '', 'format' => FORMAT_HTML];
        $this->set_data($data);
    }
}
