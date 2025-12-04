<?php
defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\core\event\user_created',
        'callback' => '\local_cequens_sms\observer::user_created',
    ],
    [
        'eventname' => '\core\event\user_enrolment_created',
        'callback' => '\local_cequens_sms\observer::user_enrolment_created',
    ],
    [
        'eventname' => '\core\event\user_password_reset',
        'callback' => '\local_cequens_sms\observer::user_password_reset',
    ],
];
