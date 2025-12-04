<?php
namespace local_externalcontactform\hook\output;

defined('MOODLE_INTERNAL') || die();

/**
 * Adds our footer link using the new Hooks API in Moodle 4.4+.
 */
class before_standard_footer_html_generation {
    /**
     * @param \core\hook\output\before_standard_footer_html_generation $hook
     */
    public static function callback(\core\hook\output\before_standard_footer_html_generation $hook): void {
        global $OUTPUT, $PAGE;

        $config = get_config('local_externalcontactform');
        if (empty($config->showinfooter) || empty($config->formurl)) {
            return;
        }
        // Enforce HTTPS to match requirement.
        if (stripos($config->formurl, 'https://') !== 0) {
            return;
        }

        // Ensure our JS is on the page (for new-tab behavior).
        $PAGE->requires->js_call_amd('local_externalcontactform/newtab', 'init');

        // Render the footer link via Mustache and append to footer html.
        $renderable = new \local_externalcontactform\output\footer_link();
        $html = $OUTPUT->render($renderable);

        // Append our html to the footer.
        $hook->add_html($html);
    }
}
