<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Extend the settings navigation with a link under "Plugins > Local plugins".
 */
function local_emailtemplate_extend_settings_navigation(settings_navigation $settingsnav, context $context) {
    if (!has_capability('local/emailtemplate:view', context_system::instance())) {
        return;
    }

    // Prefer "Local plugins".
    if ($node = $settingsnav->find('localplugins', navigation_node::TYPE_CONTAINER)) {
        $node->add(
            get_string('pluginname', 'local_emailtemplate'),
            new moodle_url('/local/emailtemplate/manage.php'),
            navigation_node::TYPE_SETTING,
            null,
            'local_emailtemplate_manage',
            new pix_icon('i/email', '')
        );
        return;
    }

    // Fallback: generic "Plugins" container (rarely needed).
    if ($node = $settingsnav->find('plugins', navigation_node::TYPE_CONTAINER)) {
        $node->add(
            get_string('pluginname', 'local_emailtemplate'),
            new moodle_url('/local/emailtemplate/manage.php'),
            navigation_node::TYPE_SETTING,
            null,
            'local_emailtemplate_manage',
            new pix_icon('i/email', '')
        );
    }
}
