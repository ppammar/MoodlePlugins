<?php
require('../../config.php');
require_login();

$context = context_system::instance();
require_capability('local/externalcontactform:viewsubmissions', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/externalcontactform/manage.php'));
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('manage:title', 'local_externalcontactform'));
$PAGE->set_heading(get_string('manage:title', 'local_externalcontactform'));

require_once(__DIR__.'/classes/table/submissions_table.php');
$table = new \local_externalcontactform\table\submissions_table('local_externalcontactform_subm');
$table->define_baseurl($PAGE->url);
$table->is_downloadable(true);
$table->show_download_buttons_at([TABLE_P_BOTTOM]);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('manage:heading', 'local_externalcontactform'));

$table->out(50, true);
echo $OUTPUT->footer();
