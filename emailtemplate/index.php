<?php
require(__DIR__.'/../../config.php');
require_login();
redirect(new moodle_url('/local/emailtemplate/manage.php'));
