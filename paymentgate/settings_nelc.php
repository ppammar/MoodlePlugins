<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $page = new admin_settingpage(
        'local_paymentgate_nelc',
        get_string('settings_nelc_title', 'local_paymentgate')
    );

    $page->add(new admin_setting_configtext(
        'local_paymentgate/nelc_gatewayname',
        get_string('cfg_gatewayname', 'local_paymentgate'),
        get_string('cfg_gatewayname_desc', 'local_paymentgate'),
        'NELC', PARAM_TEXT
    ));

    $page->add(new admin_setting_configselect(
        'local_paymentgate/nelc_environment',
        get_string('cfg_environment', 'local_paymentgate'),
        get_string('cfg_environment_desc', 'local_paymentgate'),
        'sandbox',
        [
            'sandbox' => get_string('env_sandbox', 'local_paymentgate'),
            'production' => get_string('env_production', 'local_paymentgate')
        ]
    ));

    $page->add(new admin_setting_configtext(
        'local_paymentgate/nelc_clientid',
        get_string('cfg_clientid', 'local_paymentgate'), '', '', PARAM_RAW_TRIMMED
    ));
    $page->add(new admin_setting_configpasswordunmask(
        'local_paymentgate/nelc_clientsecret',
        get_string('cfg_clientsecret', 'local_paymentgate'), '', ''
    ));
    $page->add(new admin_setting_configtext(
        'local_paymentgate/nelc_scope',
        get_string('cfg_scope', 'local_paymentgate'),
        get_string('cfg_scope_desc', 'local_paymentgate'),
        'pay', PARAM_RAW_TRIMMED
    ));

    $page->add(new admin_setting_configselect(
        'local_paymentgate/nelc_paymentmethod',
        get_string('cfg_paymentmethod', 'local_paymentgate'),
        get_string('cfg_paymentmethod_desc', 'local_paymentgate'),
        'VISA/MasterCard',
        [
            'MADA' => 'MADA',
            'VISA/MasterCard' => 'VISA/MasterCard',
            'APPLEPAY' => 'APPLEPAY',
        ]
    ));

    $page->add(new admin_setting_configtext(
        'local_paymentgate/nelc_brands',
        get_string('cfg_brands', 'local_paymentgate'),
        get_string('cfg_brands_desc', 'local_paymentgate'),
        'VISA MASTER MADA APPLEPAY', PARAM_RAW_TRIMMED
    ));

    // Attach NELC page under "Local plugins".
    $ADMIN->add('localplugins', $page);
}
