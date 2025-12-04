<?php
defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname'   => '\core\event\course_created',
        'callback'    => '\local_courseupload_enrolteacher\observer::course_created',
        'includefile' => null,
        'priority'    => 9999,
        'internal'    => false,
    ],
    [
        'eventname'   => '\core\event\course_updated',
        'callback'    => '\local_courseupload_enrolteacher\observer::course_updated',
        'includefile' => null,
        'priority'    => 9999,
        'internal'    => false,
    ],
];
