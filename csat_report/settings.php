<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Admin navigation:
 * - Plugins → Local plugins → CSAT & Survey Analysis  (settings page)
 * - Site administration → Reports → CSAT & Survey Analysis Report  (site dashboard)
 */
if ($hassiteconfig) {

    // 1) SETTINGS PAGE under Plugins → Local plugins.
    $settings = new admin_settingpage('local_csat_report',
        get_string('pluginname', 'local_csat_report')
    );

    // Keep the three config options (same as earlier).
    $settings->add(new admin_setting_configcheckbox(
        'local_csat_report/enablefeedback',
        get_string('setting_enablefeedback', 'local_csat_report'),
        get_string('setting_enablefeedback_desc', 'local_csat_report'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_csat_report/enablequestionnaire',
        get_string('setting_enablequestionnaire', 'local_csat_report'),
        get_string('setting_enablequestionnaire_desc', 'local_csat_report'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'local_csat_report/scheduleruntime',
        get_string('setting_scheduleruntime', 'local_csat_report'),
        get_string('setting_scheduleruntime_desc', 'local_csat_report'),
        '03:00'
    ));

    // Attach settings page to the Local plugins branch.
    $ADMIN->add('localplugins', $settings);

    // 2) REPORT LINK under Site administration → Reports.
    $ADMIN->add('reports',
        new admin_externalpage(
            'local_csat_report_index',                              // Unique page id.
            get_string('adminreportmenu', 'local_csat_report'),     // "CSAT & Survey Analysis Report"
            new moodle_url('/local/csat_report/index.php'),         // Target URL (site dashboard).
            'local/csat_report:view'                                // Capability required.
        )
    );
}
