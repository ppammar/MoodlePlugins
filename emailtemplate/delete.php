<?php
// local/emailtemplate/delete.php
require(__DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/emailtemplate:edit', $context);

$id      = required_param('id', PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

$manageurl = new moodle_url('/local/emailtemplate/manage.php');

// Make sure the template exists.
global $DB;
$template = $DB->get_record('local_emailtmpl', ['id' => $id], '*', MUST_EXIST);

// Page setup (only used if showing confirm UI).
$PAGE->set_url(new moodle_url('/local/emailtemplate/delete.php', ['id' => $id]));
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('delete'));
$PAGE->set_heading(get_string('pluginname', 'local_emailtemplate'));

// If confirmed and sesskey valid → delete and redirect.
if ($confirm && confirm_sesskey()) {
    // Delete language rows first, then the template row.
    $DB->delete_records('local_emailtmpl_lang', ['templateid' => $template->id]);
    $DB->delete_records('local_emailtmpl',      ['id' => $template->id]);

    redirect(
        $manageurl,
        get_string('templatedeleted', 'local_emailtemplate', $template->eventname),
        0,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

// Otherwise, show a confirmation page.
echo $OUTPUT->header();

$eventlabel = \local_emailtemplate\local\manager::event_choices()[$template->eventname] ?? $template->eventname;

// Build message.
$confirmmsg = get_string('deleteconfirm', 'local_emailtemplate', (object)[
    'event' => $eventlabel,
]);

// Yes/No URLs.
$yesurl = new moodle_url('/local/emailtemplate/delete.php', [
    'id'      => $template->id,
    'confirm' => 1,
    'sesskey' => sesskey(),
]);
$nourl = $manageurl;

// Output confirm.
echo $OUTPUT->confirm($confirmmsg, $yesurl, $nourl);

echo $OUTPUT->footer();

