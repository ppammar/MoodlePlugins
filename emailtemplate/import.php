<?php
require(__DIR__.'/../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/emailtemplate:edit', $context);

$PAGE->set_url(new moodle_url('/local/emailtemplate/import.php'));
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('import', 'local_emailtemplate'));
$PAGE->set_heading(get_string('import', 'local_emailtemplate'));

if (optional_param('submit', 0, PARAM_BOOL) && confirm_sesskey()) {
    $raw = required_param('json', PARAM_RAW_TRIMMED);
    $arr = json_decode($raw, true);
    if (!is_array($arr)) {
        print_error('invaliddata');
    }
    $now = time();
    foreach ($arr as $item) {
        $tpl = (object)$item['template'];
        unset($tpl->id);
        $tpl->timecreated = $now;
        $tpl->timemodified = $now;
        $newid = $DB->insert_record('local_emailtmpl', $tpl);
        foreach ($item['langs'] as $l) {
            $langrec = (object)$l;
            unset($langrec->id);
            $langrec->templateid = $newid;
            $langrec->timecreated = $now;
            $langrec->timemodified = $now;
            $DB->insert_record('local_emailtmpl_lang', $langrec);
        }
    }
    redirect(new moodle_url('/local/emailtemplate/manage.php'), get_string('importsuccess', 'local_emailtemplate'));
}

echo $OUTPUT->header();
echo html_writer::start_tag('form', ['method' => 'post', 'action' => $PAGE->url]);
echo html_writer::tag('div',
    html_writer::tag('label', get_string('import', 'local_emailtemplate') . ' (JSON)')
);
echo html_writer::tag('textarea', '', ['name'=>'json','rows'=>20,'cols'=>120,'class'=>'form-control']);
echo html_writer::empty_tag('input', ['type'=>'hidden','name'=>'sesskey','value'=>sesskey()]);
echo html_writer::empty_tag('br');
echo html_writer::empty_tag('input', ['type'=>'submit','name'=>'submit','value'=>get_string('import', 'local_emailtemplate'),'class'=>'btn btn-primary']);
echo html_writer::end_tag('form');
echo $OUTPUT->footer();
