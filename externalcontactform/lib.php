<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Add link to primary (flat) navigation. Opens in a new tab via AMD JS.
 * Footer link is injected using the Hooks API in
 * classes/hook/output/before_standard_footer_html_generation.php
 */
function local_externalcontactform_extend_navigation(\global_navigation $nav) {
    global $PAGE;

    $config = get_config('local_externalcontactform');
    if (empty($config->showinprimary) || empty($config->formurl)) {
        return;
    }
    // Enforce HTTPS.
    if (stripos((string)$config->formurl, 'https://') !== 0) {
        return;
    }

    $url = new moodle_url($config->formurl);
    $label = !empty($config->linktext) ? $config->linktext : get_string('contactus', 'local_externalcontactform');

    $node = $nav->add($label, $url, navigation_node::TYPE_CUSTOM, null, 'local_externalcontactform');
    $node->showinflatnavigation = true;
    $node->add_class('externalcontactform-link');

    // Ensure JS is present to force new-tab behaviour for the nav link.
    $PAGE->requires->js_call_amd('local_externalcontactform/newtab', 'init');
}

/**
 * Serve files (submission attachments) for this plugin.
 *
 * @param stdClass $course
 * @param cm_info $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function local_externalcontactform_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel !== CONTEXT_SYSTEM) {
        return false;
    }
    if ($filearea !== 'submissionfiles') {
        return false;
    }

    require_login();
    require_capability('local/externalcontactform:viewsubmissions', $context);

    $itemid = (int)array_shift($args);
    if ($itemid <= 0) {
        return false;
    }
    $filename = array_pop($args);
    $filepath = $args ? '/'.implode('/', $args).'/' : '/';

    $fs = get_file_storage();
    $file = $fs->get_file($context->id, 'local_externalcontactform', 'submissionfiles', $itemid, $filepath, $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }

    send_stored_file($file, 0, 0, true, $options);
}

