<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    // Global settings page for the plugin.
    $settings = new admin_settingpage(
        'local_paymentgate',
        get_string('pluginname', 'local_paymentgate')
    );

    $settings->add(new admin_setting_configtext(
        'local_paymentgate/amount',
        get_string('cfg_amount', 'local_paymentgate'),
        get_string('cfg_amount_desc', 'local_paymentgate'),
        '100.00', PARAM_RAW_TRIMMED
    ));
    $settings->add(new admin_setting_configtext(
        'local_paymentgate/currency',
        get_string('cfg_currency', 'local_paymentgate'),
        get_string('cfg_currency_desc', 'local_paymentgate'),
        'SAR', PARAM_ALPHANUMEXT
    ));
    $settings->add(new admin_setting_configselect(
        'local_paymentgate/activegateway',
        get_string('cfg_activegateway', 'local_paymentgate'),
        get_string('cfg_activegateway_desc', 'local_paymentgate'),
        'nelc',
        ['nelc' => 'NELC']
    ));
    $settings->add(new admin_setting_configcheckbox(
        'local_paymentgate/showpaybanner',
        get_string('cfg_showpaybanner', 'local_paymentgate'),
        get_string('cfg_showpaybanner_desc', 'local_paymentgate'),
        1
    ));

// === Global banner toggles (profile / my courses). ===
$settings->add(new admin_setting_configcheckbox(
    'local_paymentgate/showbanner_profile',
    get_string('showbanner_profile', 'local_paymentgate'),
    get_string('showbanner_profile_desc', 'local_paymentgate'),
    1
));

$settings->add(new admin_setting_configcheckbox(
    'local_paymentgate/showbanner_mycourses',
    get_string('showbanner_mycourses', 'local_paymentgate'),
    get_string('showbanner_mycourses_desc', 'local_paymentgate'),
    1
));

// === Webhook / callback settings ===
$settings->add(new admin_setting_heading(
    'local_paymentgate/webhookhdr',
    get_string('webhook_heading', 'local_paymentgate'),
    ''
));

// Enable/disable processing.
$settings->add(new admin_setting_configcheckbox(
    'local_paymentgate/webhook_enabled',
    get_string('webhook_enabled', 'local_paymentgate'),
    get_string('webhook_enabled_desc', 'local_paymentgate'),
    0
));

// Order / transaction prefix (default IHFX_).
$settings->add(new admin_setting_configtext(
    'local_paymentgate/orderprefix',
    get_string('orderprefix', 'local_paymentgate'),
    get_string('orderprefix_desc', 'local_paymentgate'),
    'IHFX_',
    PARAM_ALPHANUMEXT
));

// Webhook token (masked). We’ll provide a generate button and copy controls via a helper script.
$settings->add(new admin_setting_configpasswordunmask(
    'local_paymentgate/webhook_token',
    get_string('webhook_token', 'local_paymentgate'),
    get_string('webhook_token_desc', 'local_paymentgate'),
    ''
));

// Show callback URL + Generate/Copy helpers.
$callbackurl = (new moodle_url('/local/paymentgate/callback.php'))->out(false);
$generateurl = new moodle_url('/local/paymentgate/generate_token.php', ['sesskey' => sesskey()]);
$settings->add(new admin_setting_heading(
    'local_paymentgate/webhookhelper',
    '',
    html_writer::div(
        html_writer::tag('strong', get_string('callback_url', 'local_paymentgate')) . ' ' .
        html_writer::tag('code', s($callbackurl), ['id' => 'lpg-callback-url']) . ' ' .
        html_writer::link('#', get_string('copy', 'local_paymentgate'), ['id' => 'lpg-copy-url', 'class' => 'btn btn-secondary btn-sm']) .
        html_writer::empty_tag('br') .
        html_writer::link($generateurl, get_string('generate_token', 'local_paymentgate'), ['class' => 'btn btn-primary btn-sm mt-2']) . ' ' .
        html_writer::link('#', get_string('copy_token', 'local_paymentgate'), ['id' => 'lpg-copy-token', 'class' => 'btn btn-secondary btn-sm mt-2']) .
        html_writer::tag('p', get_string('copy_token_hint', 'local_paymentgate'), ['class' => 'dimmed_text mt-2']) .
        // Tiny JS to copy URL and the current value of the masked token input.
        html_writer::tag('script',
            "(function(){function cp(t){navigator.clipboard&&navigator.clipboard.writeText(t).then(function(){alert('".get_string('copied', 'local_paymentgate')."');});}
              var btnu=document.getElementById('lpg-copy-url'); if(btnu){btnu.addEventListener('click',function(e){e.preventDefault();cp(document.getElementById('lpg-callback-url').textContent);});}
              var btnt=document.getElementById('lpg-copy-token'); if(btnt){btnt.addEventListener('click',function(e){e.preventDefault();
                var input=document.querySelector('input[name=\"s_local_paymentgate_webhook_token\"]')||document.querySelector('input[id$=\"webhook_token\"]');
                if(input && input.value){cp(input.value);} else {alert('".get_string('token_not_visible', 'local_paymentgate')."');}
              });}})();"
        )
    )
));

// === Behavioural settings ===
$settings->add(new admin_setting_configcheckbox(
    'local_paymentgate/enforce_manual_enrol_payment',
    get_string('enforce_manual_enrol_payment', 'local_paymentgate'),
    get_string('enforce_manual_enrol_payment_desc', 'local_paymentgate'),
    0 // Default: No (unchecked)
));

    // Attach global page under "Local plugins".
    $ADMIN->add('localplugins', $settings);

    // Load the NELC settings page (it will add itself under localplugins).
    require_once(__DIR__ . '/settings_nelc.php');
}
