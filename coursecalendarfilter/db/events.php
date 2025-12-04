<?php
return [
    ['eventname' => '\\core\\event\\course_created', 'callback' => '\\local_coursecalendarfilter\\observer::course_updated'],
    ['eventname' => '\\core\\event\\course_updated', 'callback' => '\\local_coursecalendarfilter\\observer::course_updated'],
    ['eventname' => '\\core\\event\\user_enrolment_created', 'callback' => '\\local_coursecalendarfilter\\observer::course_updated'],
];
