<?php
defined('MOODLE_INTERNAL') || die();

$capabilities = [
    'local/externalcontactform:submit' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'user'  => CAP_ALLOW,
            'guest' => CAP_ALLOW
        ]
    ],
    'local/externalcontactform:viewsubmissions' => [
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'manager' => CAP_ALLOW
        ]
    ],
    'local/externalcontactform:manage' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'manager' => CAP_ALLOW
        ]
    ],
];
