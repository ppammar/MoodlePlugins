<?php
require(__DIR__.'/../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/emailtemplate:edit', $context);

$id = required_param('id', PARAM_INT);
require_sesskey();

$newid = \local_emailtemplate\local\manager::clone_template($id);
redirect(new moodle_url('/local/emailtemplate/manage.php'), get_string('templatecloned', 'local_emailtemplate'));
