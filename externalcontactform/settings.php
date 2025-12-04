<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $page = new admin_settingpage('local_externalcontactform',
        get_string('pluginname', 'local_externalcontactform'));
    $ADMIN->add('localplugins', $page);

    // Support email (single recipient) - default per requirement.
    $page->add(new admin_setting_configtext(
        'local_externalcontactform/supportemail',
        get_string('setting:supportemail', 'local_externalcontactform'),
        get_string('setting:supportemail_desc', 'local_externalcontactform'),
        'cc@lcgpa.gov.sa', PARAM_EMAIL
    ));

    // Email subject (Arabic default).
    $page->add(new admin_setting_configtext(
        'local_externalcontactform/emailsubject',
        get_string('setting:emailsubject', 'local_externalcontactform'),
        '',
        'الدعم الفني – منصة التدريب الإلكتروني', PARAM_TEXT
    ));

    // Link label for nav/footer.
    $page->add(new admin_setting_configtext(
        'local_externalcontactform/linktext',
        get_string('setting:linktext', 'local_externalcontactform'),
        '',
        get_string('contactus', 'local_externalcontactform'), PARAM_TEXT
    ));

    // Form URL (configurable, must be HTTPS if changed) - defaults to plugin route.
    global $CFG;
    $defaulturl = $CFG->wwwroot . '/local/externalcontactform/index.php';
    $page->add(new admin_setting_configtext(
        'local_externalcontactform/formurl',
        get_string('setting:formurl', 'local_externalcontactform'),
        get_string('setting:formurl_desc', 'local_externalcontactform'),
        $defaulturl, PARAM_URL
    ));

    // Toggles for where to show links.
    $page->add(new admin_setting_configcheckbox(
        'local_externalcontactform/showinprimary',
        get_string('setting:showinprimary', 'local_externalcontactform'),
        '', 1
    ));
    $page->add(new admin_setting_configcheckbox(
        'local_externalcontactform/showinfooter',
        get_string('setting:showinfooter', 'local_externalcontactform'),
        '', 1
    ));

    // reCAPTCHA for logged-in users (guests always get CAPTCHA).
    $page->add(new admin_setting_configcheckbox(
        'local_externalcontactform/captcha_loggedin',
        get_string('setting:captcha_loggedin', 'local_externalcontactform'),
        get_string('setting:captcha_loggedin_desc', 'local_externalcontactform'),
        1
    ));

    // Attachments.
    $page->add(new admin_setting_configtext(
        'local_externalcontactform/maxfiles',
        get_string('setting:maxfiles', 'local_externalcontactform'),
        '', 3, PARAM_INT
    ));
    $page->add(new admin_setting_configtext(
        'local_externalcontactform/maxbytes',
        get_string('setting:maxbytes', 'local_externalcontactform'),
        get_string('setting:maxbytes_desc', 'local_externalcontactform'),
        10485760, PARAM_INT // 10 MB
    ));
    $page->add(new admin_setting_configtext(
        'local_externalcontactform/acceptedtypes',
        get_string('setting:acceptedtypes', 'local_externalcontactform'),
        get_string('setting:acceptedtypes_desc', 'local_externalcontactform'),
        '.pdf,.png,.jpg,.jpeg,.doc,.docx', PARAM_RAW_TRIMMED
    ));
}

$ADMIN->add('reports', new admin_externalpage(
    'local_externalcontactform_manage',
    get_string('manage:title', 'local_externalcontactform'),
    new moodle_url('/local/externalcontactform/manage.php'),
    'local/externalcontactform:viewsubmissions'
));
