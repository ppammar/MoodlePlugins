<?php
defined('MOODLE_INTERNAL') || die();

$capabilities = [

    // Manage mapping inside a course.
    'local/success_rate:manage' => [
        'riskbitmask' => RISK_CONFIG,
        'captype'      => 'write',
        'contextlevel' => CONTEXT_COURSE,
        'archetypes'   => [
            'editingteacher' => CAP_ALLOW,
            'manager'        => CAP_ALLOW,
        ]
    ],

    // View course-level success rate report.
    'local/success_rate:view' => [
        'riskbitmask' => RISK_PERSONAL,
        'captype'      => 'read',
        'contextlevel' => CONTEXT_COURSE,
        'archetypes'   => [
            'teacher'         => CAP_ALLOW,
            'editingteacher'  => CAP_ALLOW,
            'manager'         => CAP_ALLOW,
        ]
    ],

    // NEW: System-level view for administrators.
    'local/success_rate:viewall' => [
        'riskbitmask' => RISK_PERSONAL,
        'captype'      => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes'   => [
            'manager' => CAP_ALLOW,
            'admin'   => CAP_ALLOW,
        ]
    ],
];

