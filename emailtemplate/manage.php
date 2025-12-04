<?php
// File: local/emailtemplate/manage.php
require(__DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/emailtemplate:view', $context);

$PAGE->set_url(new moodle_url('/local/emailtemplate/manage.php'));
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('pluginname', 'local_emailtemplate'));
$PAGE->set_heading(get_string('pluginname', 'local_emailtemplate'));

$canedit = has_capability('local/emailtemplate:edit', $context);

global $DB;

// All templates.
$templates = $DB->get_records('local_emailtmpl', null, 'eventname ASC');

// Event labels.
$eventchoices = \local_emailtemplate\local\manager::event_choices();
$eventlabel = function(string $eventname) use ($eventchoices): string {
    return $eventchoices[$eventname] ?? $eventname;
};

/**
 * Prefer Arabic ('ar') for display/links, else 'en', else first available.
 *
 * @return array{row:?stdClass,lang:string}
 */
$pick_display_langrow = function(int $templateid): array {
    global $DB;

    // Prefer Arabic.
    if ($row = $DB->get_record('local_emailtmpl_lang', ['templateid' => $templateid, 'lang' => 'ar'])) {
        return ['row' => $row, 'lang' => 'ar'];
    }
    // Then English.
    if ($row = $DB->get_record('local_emailtmpl_lang', ['templateid' => $templateid, 'lang' => 'en'])) {
        return ['row' => $row, 'lang' => 'en'];
    }
    // Else first available (stable by id).
    $row = $DB->get_record_sql(
        "SELECT * FROM {local_emailtmpl_lang} WHERE templateid = :tid ORDER BY id ASC",
        ['tid' => $templateid],
        IGNORE_MULTIPLE
    );
    return ['row' => $row ?: null, 'lang' => $row->lang ?? 'ar'];
};

// Build rows for mustache.
$rows = [];
foreach ($templates as $tpl) {
    // Gather all language variants for chips.
    $langrows = $DB->get_records('local_emailtmpl_lang', ['templateid' => $tpl->id], 'lang ASC', 'id,lang,subject');
    $langs = [];
    foreach ($langrows as $lr) {
        $langs[] = $lr->lang; // e.g. ['ar','en']
    }

    // Pick which language row to show subject from (ar → en → first).
    $pick = $pick_display_langrow((int)$tpl->id);
    $displayrow  = $pick['row'];
    $displaylang = $pick['lang'];

    $subject = ($displayrow && !empty($displayrow->subject)) ? (string)$displayrow->subject : '[' . get_string('none') . ']';
    $subjectshort = shorten_text($subject, 140, true, ' …');

    $rows[] = [
        'id'             => (int)$tpl->id,
        'eventname'      => s($tpl->eventname),
        'eventlabel'     => format_string($eventlabel($tpl->eventname)),
        'subject'        => $subjectshort,
        'enabled'        => !empty($tpl->enabled),
        'enabledlabel'   => !empty($tpl->enabled) ? get_string('active') : get_string('disabled', 'moodle'),
        'fallback'       => !empty($tpl->usefallback),
        'fallbacklabel'  => !empty($tpl->usefallback) ? get_string('yes') : get_string('no'),
        'langs'          => array_values($langs),
        'canedit'        => $canedit,

        // Actions default to the chosen display language (ar if present, else en, else first).
        'editurl'        => (new moodle_url('/local/emailtemplate/edit.php',    ['id' => $tpl->id, 'lang' => $displaylang]))->out(false),
        'previewurl'     => (new moodle_url('/local/emailtemplate/preview.php', ['id' => $tpl->id, 'lang' => $displaylang]))->out(false),
        'cloneurl'       => (new moodle_url('/local/emailtemplate/clone.php',   ['id' => $tpl->id]))->out(false),
        'deleteurl'      => (new moodle_url('/local/emailtemplate/delete.php',  ['id' => $tpl->id, 'sesskey' => sesskey()]))->out(false),
    ];
}

$addurl    = (new moodle_url('/local/emailtemplate/edit.php'))->out(false);
$exporturl = (new moodle_url('/local/emailtemplate/export.php'))->out(false);
$importurl = (new moodle_url('/local/emailtemplate/import.php'))->out(false);

echo $OUTPUT->header();

echo $OUTPUT->render_from_template('local_emailtemplate/manage', [
    'title'     => get_string('pluginname', 'local_emailtemplate'),
    'hasrows'   => !empty($rows),
    'rows'      => array_values($rows),
    'canedit'   => $canedit,
    'addurl'    => $addurl,
    'exporturl' => $exporturl,
    'importurl' => $importurl,
]);

echo $OUTPUT->footer();

