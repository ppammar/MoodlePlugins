<?php
defined('MOODLE_INTERNAL') || die();

$ADMIN->add(
    'reports',
    new admin_externalpage(
        'local_success_rate_systemreport',
        get_string('systemreport', 'local_success_rate'),
        new moodle_url('/local/success_rate/systemreport.php'),
        'local/success_rate:viewall'
    )
);
