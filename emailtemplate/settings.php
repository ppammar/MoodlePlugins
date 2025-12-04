<?php
defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/authlib.php');

if ($hassiteconfig) {
    // 1) Manage page (your existing admin UI).
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_emailtemplate_manage',
        get_string('pluginname', 'local_emailtemplate'),
        new moodle_url('/local/emailtemplate/manage.php'),
        ['local/emailtemplate:view']
    ));

    // 2) Settings page (new): multiselect for auth methods to welcome on user_created.
    $settingspage = new admin_settingpage(
        'local_emailtemplate_settings',
        get_string('settingspage', 'local_emailtemplate')
    );

    // Build choices from enabled auth plugins (pretty names).
    $enabledauths = get_enabled_auth_plugins(); // ['manual','email','oauth2','nafath',...]
    $choices = [];
    foreach ($enabledauths as $authname) {
        // Try to get human label. Fallback to component name.
        $label = get_string_manager()->string_exists('pluginname', 'auth_' . $authname)
            ? get_string('pluginname', 'auth_' . $authname)
            : $authname;
        $choices[$authname] = $label;
    }

    // Default = all enabled auths selected.
    $default = array_values($enabledauths);

    $settingspage->add(new admin_setting_configmultiselect(
        'local_emailtemplate/welcomeauths',
        get_string('setting_welcomeauths', 'local_emailtemplate'),
        get_string('setting_welcomeauths_desc', 'local_emailtemplate'),
        $default,
        $choices
    ));

    $ADMIN->add('localplugins', $settingspage);
}
