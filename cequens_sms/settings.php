<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_cequens_sms', get_string('pluginname', 'local_cequens_sms'));

    $settings->add(new admin_setting_configtext('local_cequens_sms/apiurl', get_string('apiurl', 'local_cequens_sms'), '', 'https://apis.cequens.com/sms/v1/messages', PARAM_URL));
    $settings->add(new admin_setting_configtext('local_cequens_sms/apikey', get_string('apikey', 'local_cequens_sms'), '', ''));
    $settings->add(new admin_setting_configtext('local_cequens_sms/sender', get_string('sender', 'local_cequens_sms'), '', ''));

    $settings->add(new admin_setting_configcheckbox('local_cequens_sms/enablereg', get_string('enablereg', 'local_cequens_sms'), '', 1));
    $settings->add(new admin_setting_configcheckbox('local_cequens_sms/enableenrol', get_string('enableenrol', 'local_cequens_sms'), '', 1));
    $settings->add(new admin_setting_configcheckbox('local_cequens_sms/enablereset', get_string('enablereset', 'local_cequens_sms'), '', 1));

    $settings->add(new admin_setting_heading('local_cequens_sms/templateheader', get_string('templatesection', 'local_cequens_sms'), ''));

    $settings->add(new admin_setting_configtextarea('local_cequens_sms/templatereg', get_string('templatereg', 'local_cequens_sms'), '', 'Hello {{fullname}}, your account has been created.'));
    $settings->add(new admin_setting_configtextarea('local_cequens_sms/templateenrol', get_string('templateenrol', 'local_cequens_sms'), '', 'Hi {{fullname}}, you are now enrolled in {{course}}.'));
    $settings->add(new admin_setting_configtextarea('local_cequens_sms/templatereset', get_string('templatereset', 'local_cequens_sms'), '', 'Hello {{fullname}}, your password has been reset.'));

    $ADMIN->add('localplugins', $settings);

    // Add Bulk SMS link under Server
    $ADMIN->add('server', new admin_externalpage('local_cequens_sms_bulksms', get_string('bulksms', 'local_cequens_sms'), new moodle_url('/local/cequens_sms/bulk_sms.php'), 'moodle/site:config'));
}
