<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {

    $settings = new admin_settingpage(
        'local_traineravailability',
        get_string('pluginname', 'local_traineravailability')
    );

    // Enable flag.
    $settings->add(new admin_setting_configcheckbox(
        'local_traineravailability/enabled',
        get_string('enabled', 'local_traineravailability'),
        get_string('enabled_desc', 'local_traineravailability'),
        0
    ));

    // Mode: restrict or warn.
    $settings->add(new admin_setting_configselect(
        'local_traineravailability/mode',
        get_string('mode', 'local_traineravailability'),
        get_string('mode_desc', 'local_traineravailability'),
        'warn',
        [
            'restrict' => get_string('mode_restrict', 'local_traineravailability'),
            'warn'     => get_string('mode_warn', 'local_traineravailability'),
        ]
    ));

    // Buffer minutes.
    $settings->add(new admin_setting_configtext(
        'local_traineravailability/bufferminutes',
        get_string('bufferminutes', 'local_traineravailability'),
        get_string('bufferminutes_desc', 'local_traineravailability'),
        15,
        PARAM_INT
    ));

    // Trainer roles (FIXED).
    $roles = role_get_names(null, ROLENAME_ORIGINAL);
    $roleoptions = [];

    foreach ($roles as $id => $role) {
        // Moodle returns objects; extract the proper name string.
        if (is_object($role)) {
            $roleoptions[$id] = $role->localname ?? $role->name ?? "Role {$id}";
        } else {
            // Fallback (should never happen but safe).
            $roleoptions[$id] = (string)$role;
        }
    }

    $settings->add(new admin_setting_configmultiselect(
        'local_traineravailability/trainerroles',
        get_string('trainerroles', 'local_traineravailability'),
        get_string('trainerroles_desc', 'local_traineravailability'),
        [],
        $roleoptions
    ));

    // Timesource.
    $settings->add(new admin_setting_configselect(
        'local_traineravailability/timesource',
        get_string('timesource', 'local_traineravailability'),
        get_string('timesource_desc', 'local_traineravailability'),
        'coursedates',
        [
            'coursedates' => get_string('timesource_coursedates', 'local_traineravailability')
        ]
    ));

    // Missing time policy.
    $settings->add(new admin_setting_configselect(
        'local_traineravailability/missingtimepolicy',
        get_string('missingtimepolicy', 'local_traineravailability'),
        get_string('missingtimepolicy_desc', 'local_traineravailability'),
        'allow',
        [
            'allow' => get_string('missingtimepolicy_allow', 'local_traineravailability'),
            'block' => get_string('missingtimepolicy_block', 'local_traineravailability')
        ]
    ));

    // Logging.
    $settings->add(new admin_setting_configcheckbox(
        'local_traineravailability/logconflicts',
        get_string('logconflicts', 'local_traineravailability'),
        get_string('logconflicts_desc', 'local_traineravailability'),
        1
    ));

    $ADMIN->add('localplugins', $settings);
}

