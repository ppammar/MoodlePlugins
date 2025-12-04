<?php
defined('MOODLE_INTERNAL') || die();

$capabilities = [
    'local/csat_report:manage' => [
        'riskbitmask' => RISK_CONFIG,
        'captype'     => 'write',
        'contextlevel'=> CONTEXT_COURSE,
        'archetypes'  => [
            'editingteacher' => CAP_ALLOW,
            'manager'        => CAP_ALLOW,
        ],
    ],
    'local/csat_report:view' => [
        'captype'     => 'read',
        'contextlevel'=> CONTEXT_COURSE,
        'archetypes'  => [
            'teacher' => CAP_ALLOW,
            'manager' => CAP_ALLOW,
        ],
    ],
];

