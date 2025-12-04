<?php
require(__DIR__.'/../../config.php');
require_login();
require_capability('moodle/site:config', context_system::instance()); // admin only

$courseid = required_param('id', PARAM_INT);
\local_courseupload_enrolteacher\local\enrol_service::process_course($courseid, $USER->id);
redirect(new moodle_url('/local/courseupload_enrolteacher/log.php'));

