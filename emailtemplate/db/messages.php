<?php
defined('MOODLE_INTERNAL') || die();

$messageproviders = [
    'customtemplate' => [
        'capability' => 'moodle/site:sendmessage',
        'defaults' => [
            // Disable popup by default:
            'popup' => MESSAGE_DISALLOWED,
            // Enable email by default for logged-in & logged-off:
            'email' => MESSAGE_PERMITTED + MESSAGE_DEFAULT_LOGGEDIN + MESSAGE_DEFAULT_LOGGEDOFF,
        ],
    ],
];

