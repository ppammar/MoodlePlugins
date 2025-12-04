<?php
defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname'   => '\core\event\user_enrolment_created',
        'callback'    => '\local_paymentgate\observers::user_enrolment_created',
        'internal'    => false,
        'priority'    => 9999, // run late to undo any enrol if unpaid
    ],
];

