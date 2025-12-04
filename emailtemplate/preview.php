<?php
// File: local/emailtemplate/preview.php
require(__DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/emailtemplate:view', $context);

$id   = required_param('id', PARAM_INT);
$lang = optional_param('lang', '', PARAM_ALPHANUMEXT);

$PAGE->set_url(new moodle_url('/local/emailtemplate/preview.php', ['id' => $id, 'lang' => $lang]));
$PAGE->set_context($context);
$PAGE->set_pagelayout('popup');
$PAGE->set_title(get_string('preview', 'local_emailtemplate'));
$PAGE->set_heading(get_string('preview', 'local_emailtemplate'));

global $DB, $CFG, $SITE;

$template = $DB->get_record('local_emailtmpl', ['id' => $id], '*', MUST_EXIST);

// Determine lang row: prefer requested, else 'en', else first.
$langrow = null;
if ($lang !== '') {
    $langrow = $DB->get_record('local_emailtmpl_lang', ['templateid' => $id, 'lang' => $lang]);
}
if (!$langrow) {
    $langrow = $DB->get_record('local_emailtmpl_lang', ['templateid' => $id, 'lang' => 'en']);
}
if (!$langrow) {
    $langrow = $DB->get_record_sql(
        "SELECT * FROM {local_emailtmpl_lang} WHERE templateid = :tid ORDER BY id ASC",
        ['tid' => $id],
        IGNORE_MULTIPLE
    );
}
if (!$langrow) {
    print_error('error', 'local_emailtemplate', '', 'No language content found for this template.');
}
$lang = $langrow->lang;

// Build preview context (use helper if present).
if (method_exists(\local_emailtemplate\local\placeholders::class, 'sample_context_for_event')) {
    $ctx = \local_emailtemplate\local\placeholders::sample_context_for_event($template->eventname);
} else {
    // Generic minimal sample.
    $ctx = [
        'site' => [
            'fullname'  => format_string($SITE->fullname),
            'shortname' => format_string($SITE->shortname),
            'url'       => $CFG->wwwroot,
        ],
        'user' => [
            'id'        => 123,
            'username'  => 'testuser',
            'firstname' => 'Test',
            'lastname'  => 'User',
            'email'     => 'test@example.com',
        ],
        'course' => [
            'id'        => 42,
            'fullname'  => 'Sample Course',
            'shortname' => 'SAMPLE101',
            'url'       => $CFG->wwwroot . '/course/view.php?id=42',
        ],
        'link' => [
            'login' => $CFG->wwwroot . '/login/index.php',
        ],
    ];
}

$mustache = new \Mustache_Engine();
$subject  = trim($mustache->render($langrow->subject ?? '', $ctx));
$bodyhtml = trim($mustache->render($langrow->body ?? '',    $ctx));

echo $OUTPUT->header();
echo html_writer::tag('p', get_string('language') . ': ' . s($lang), ['class' => 'text-muted']);
echo html_writer::tag('h4', s($subject ?: '[' . get_string('none') . ']'));
echo html_writer::div($bodyhtml ?: '<p>(' . get_string('none') . ')</p>', 'card card-body');
echo $OUTPUT->footer();
