<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_courseupload_enrolteacher',
        get_string('pluginname', 'local_courseupload_enrolteacher'));

    // Enable/disable processing.
    $settings->add(new admin_setting_configcheckbox(
        'local_courseupload_enrolteacher/enabled',
        get_string('setting:enabled', 'local_courseupload_enrolteacher'),
        get_string('setting:enabled_desc', 'local_courseupload_enrolteacher'),
        1
    ));

    // Clear the custom field upon successful enrolment or skip.
    $settings->add(new admin_setting_configcheckbox(
        'local_courseupload_enrolteacher/clearcustomfield',
        get_string('setting:clearcustomfield', 'local_courseupload_enrolteacher'),
        get_string('setting:clearcustomfield_desc', 'local_courseupload_enrolteacher'),
        1
    ));

    // Fallback role shortname if 'editingteacher' not found.
    $settings->add(new admin_setting_configtext(
        'local_courseupload_enrolteacher/fallbackroleshortname',
        get_string('setting:fallbackroleshortname', 'local_courseupload_enrolteacher'),
        get_string('setting:fallbackroleshortname_desc', 'local_courseupload_enrolteacher'),
        'editingteacher'
    ));

    // Settings page in Local plugins.
    $ADMIN->add('localplugins', $settings);

    // Log page under reports.
    $ADMIN->add('reports', new admin_externalpage(
        'local_courseupload_enrolteacher_log',
        get_string('logpagetitle', 'local_courseupload_enrolteacher'),
        new moodle_url('/local/courseupload_enrolteacher/log.php'),
        'local/courseupload_enrolteacher:viewlogs'
    ));
}
