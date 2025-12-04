<?php
defined('MOODLE_INTERNAL') || die();

$observers = [
    ['eventname' => '\core\event\user_created',
     'callback'  => '\local_emailtemplate\event\observer::user_created',
     'priority'  => 9999, 'internal' => false],

    // Enrol events — observe BOTH:
    ['eventname' => '\core\event\user_enrolled',
     'callback'  => '\local_emailtemplate\event\observer::user_enrolled',
     'priority'  => 9999, 'internal' => false],
    ['eventname' => '\core\event\user_enrolment_created',
     'callback'  => '\local_emailtemplate\event\observer::user_enrolment_created',
     'priority'  => 9999, 'internal' => false],

    ['eventname' => '\core\event\course_completed',
     'callback'  => '\local_emailtemplate\event\observer::course_completed',
     'priority'  => 9999, 'internal' => false],
    ['eventname' => '\mod_certificate\event\certificate_issued',
     'callback'  => '\local_emailtemplate\event\observer::certificate_issued',
     'priority'  => 9999, 'internal' => false],
];
