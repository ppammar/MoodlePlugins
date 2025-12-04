<?php
// File: local/emailtemplate/edit.php
require(__DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/emailtemplate:edit', $context);

$id   = optional_param('id', 0, PARAM_INT);                 // template id
$lang = optional_param('lang', '', PARAM_ALPHANUMEXT);      // language variant row

$PAGE->set_url(new moodle_url('/local/emailtemplate/edit.php', ['id' => $id, 'lang' => $lang]));
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('pluginname', 'local_emailtemplate'));
$PAGE->set_heading(get_string('pluginname', 'local_emailtemplate'));
$PAGE->requires->css(new moodle_url('/local/emailtemplate/styles.css'));
$PAGE->requires->js_call_amd('local_emailtemplate/forcecodemirrorltr', 'init');
global $DB;

$template = null;
if ($id) {
    $template = $DB->get_record('local_emailtmpl', ['id' => $id], '*', MUST_EXIST);
}

// Determine language to edit:
if ($id) {
    // Existing template: prefer requested $lang, else 'en', else first available.
    if ($lang === '') {
        // prefer en
        if ($DB->record_exists('local_emailtmpl_lang', ['templateid' => $id, 'lang' => 'en'])) {
            $lang = 'en';
        } else {
            $first = $DB->get_record_sql(
                "SELECT lang FROM {local_emailtmpl_lang} WHERE templateid = :tid ORDER BY id ASC",
                ['tid' => $id],
                IGNORE_MULTIPLE
            );
            $lang = $first ? $first->lang : 'en';
        }
    }
} else {
    // New template: default editing language to 'en' if not provided.
    $lang = $lang ?: 'en';
}

/*
 // Build list of languages available for this template (for the dropdown).
$availablelangs = [];
if ($id) {
    $rows = $DB->get_records('local_emailtmpl_lang', ['templateid' => $id], 'id ASC', 'id,lang');
    foreach ($rows as $r) {
        $availablelangs[$r->lang] = $r->lang;
    }
}
if (!isset($availablelangs[$lang])) {
    $availablelangs[$lang] = $lang; // include selected even if new
}
 */
// Build language choices: all installed languages, labelled, so you can add new variants easily.
$stringmanager = get_string_manager();
$alllangs = $stringmanager->get_list_of_translations(); // ['en' => 'English (en)', 'ar' => 'Arabic (ar)', ...]
$availablelangs = [];

// Prefer readable labels; fall back to the code itself.
foreach ($alllangs as $code => $label) {
    $availablelangs[$code] = $label ?: $code;
}

// Ensure current $lang exists even if not installed (edge case).
if (!isset($availablelangs[$lang])) {
    $availablelangs[$lang] = $lang;
}
// Load lang row (may be null if creating a new lang variant).
$langrow = null;
if ($id) {
    $langrow = $DB->get_record('local_emailtmpl_lang', ['templateid' => $id, 'lang' => $lang]);
}

// Form handling.
require_once($CFG->libdir . '/formslib.php');

class local_emailtemplate_edit_form extends moodleform {
    private $availablelangs;
    public function __construct($action = null, $customdata = null, $method = 'post', $target = '', $attributes = null, $editable = true, $ajaxformdata = null) {
        $this->availablelangs = $customdata['availablelangs'] ?? ['en' => 'en'];
        parent::__construct($action, $customdata, $method, $target, $attributes, $editable, $ajaxformdata);
    }
    public function definition() {
        $m = $this->_form;
        $cd = $this->_customdata;

        $eventchoices = \local_emailtemplate\local\manager::event_choices();

        $m->addElement('hidden', 'id');
        $m->setType('id', PARAM_INT);
        $m->setDefault('id', (int)($cd['id'] ?? 0));

        $m->addElement('select', 'eventname', get_string('event', 'local_emailtemplate'), $eventchoices);
        $m->setType('eventname', PARAM_RAW_TRIMMED);
        if (!empty($cd['locked_event'])) {
            $m->freeze('eventname');
        }

        // Language selector explicitly NOT tied to site UI language.
        $m->addElement('select', 'lang', get_string('language'), $this->availablelangs);
        $m->setType('lang', PARAM_ALPHANUMEXT);

        $m->addElement('advcheckbox', 'enabled', get_string('enabled', 'local_emailtemplate'));
        $m->setType('enabled', PARAM_BOOL);

        $m->addElement('advcheckbox', 'usefallback', get_string('fallback', 'local_emailtemplate'));
        $m->setType('usefallback', PARAM_BOOL);

        $m->addElement('text', 'subject', get_string('subject', 'local_emailtemplate'));
        $m->setType('subject', PARAM_TEXT);

        $m->addElement('editor', 'body', get_string('body', 'local_emailtemplate'), null, [
            'maxfiles' => 0,
            'trusttext' => false,
            'subdirs' => 0,
        ]);

        $this->add_action_buttons(true, get_string('savechanges'));
    }
}

$mform = new local_emailtemplate_edit_form(null, [
    'id'            => $id,
    'availablelangs'=> $availablelangs,
    'locked_event'  => !empty($template),
]);

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/local/emailtemplate/manage.php'));
}

if ($data = $mform->get_data()) {
    require_sesskey();

    // Normalise/sanitise values.
    $eventname = trim((string)$data->eventname);
    $langcode  = trim((string)$data->lang);
    // Ensure the lang value is actually the code (e.g. 'en', 'ar', 'ar_sa'), not the label.
    // Strip spaces and keep simple codes.
    $langcode  = preg_replace('~\s+~', '', $langcode);
    if ($langcode === '') {
        $langcode = 'en';
    }

    // Trim subject to 255 (typical column size).
    $subject = trim((string)($data->subject ?? ''));
    if (core_text::strlen($subject) > 255) {
        $subject = core_text::substr($subject, 0, 255);
    }
    $bodytext = $data->body['text'] ?? '';

    // 1) Find or create the template row (ONE per event).
    if (empty($id)) {
        // If an event already has a template, reuse it instead of inserting a duplicate.
        if ($existing = \local_emailtemplate\local\manager::get_template_by_event($eventname)) {
            $template = $existing;
            $id = (int)$template->id;
            // Optionally update switches from form.
            $template->enabled      = !empty($data->enabled) ? 1 : 0;
            $template->usefallback  = !empty($data->usefallback) ? 1 : 0;
            $template->timemodified = time();
            $DB->update_record('local_emailtmpl', $template);
        } else {
            $template = (object)[
                'eventname'   => $eventname,
                'enabled'     => !empty($data->enabled) ? 1 : 0,
                'usefallback' => !empty($data->usefallback) ? 1 : 0,
                'timecreated' => time(),
                'timemodified'=> time(),
            ];
            $template->id = $DB->insert_record('local_emailtmpl', $template);
            $id = (int)$template->id;
        }
    } else {
        $template = $DB->get_record('local_emailtmpl', ['id' => $id], '*', MUST_EXIST);
        // Do not change eventname on edit (frozen in form), just update switches.
        $template->enabled      = !empty($data->enabled) ? 1 : 0;
        $template->usefallback  = !empty($data->usefallback) ? 1 : 0;
        $template->timemodified = time();
        $DB->update_record('local_emailtmpl', $template);
    }

    // 2) Upsert the language row (ONE per templateid+lang).
    try {
        \local_emailtemplate\local\manager::upsert_lang_content(
            $template->id,
            $langcode,
            $subject,
            $bodytext,
            FORMAT_HTML
        );
    } catch (dml_exception $e) {
        // Show the real reason instead of the generic page.
        debugging('local_emailtemplate: upsert_lang_content failed: '.$e->getMessage(), DEBUG_DEVELOPER);
        print_error('dberror', 'error', new moodle_url('/local/emailtemplate/edit.php', ['id' => $id, 'lang' => $langcode]), $e->getMessage());
    }

    redirect(
        new moodle_url('/local/emailtemplate/manage.php'),
        get_string('changessaved'),
        0,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

// Defaults for form.
$defaults = [
    'id'         => $id,
    'eventname'  => $template->eventname ?? '',
    'lang'       => $lang,
    'enabled'    => !empty($template->enabled),
    'usefallback'=> !empty($template->usefallback),
    'subject'    => $langrow->subject ?? '',
    'body'       => [
        'text'   => $langrow->body ?? '',
        'format' => FORMAT_HTML,
    ],
];

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('edit'), 2);
$mform->set_data($defaults);
$mform->display();

// Placeholder panel (independent of UI lang).
if (!empty($defaults['eventname'])) {
    $ph = \local_emailtemplate\local\placeholders::list_for_event($defaults['eventname']);
    if ($ph) {
        echo html_writer::start_div('mt-3 card card-body');
        echo html_writer::tag('h5', get_string('availableplaceholders', 'local_emailtemplate'));
        echo html_writer::start_tag('ul');
        foreach ($ph as $key => $label) {
            echo html_writer::tag('li', html_writer::tag('code', s($key)) . ' — ' . s($label));
        }
        echo html_writer::end_tag('ul');
        echo html_writer::end_div();
    }
}

echo $OUTPUT->footer();

