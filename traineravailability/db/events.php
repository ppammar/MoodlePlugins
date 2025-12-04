<?php
defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname'   => '\core\event\user_enrolment_created',
        'callback'    => '\local_traineravailability\observer::user_enrolment_created',
        'includefile' => '/local/traineravailability/classes/observer.php',
        'priority'    => 9999,
    ],
    [
        'eventname'   => '\core\event\role_assigned',
        'callback'    => '\local_traineravailability\observer::role_assigned',
        'includefile' => '/local/traineravailability/classes/observer.php',
        'priority'    => 9999,
    ],
];

