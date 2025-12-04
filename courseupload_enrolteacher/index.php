<?php
require(__DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/courseupload_enrolteacher:viewlogs', $context);

redirect(new moodle_url('/local/courseupload_enrolteacher/log.php'));
