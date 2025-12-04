<?php
namespace local_emailtemplate\local;

defined('MOODLE_INTERNAL') || die();

class templater {
    /**
     * Render subject/html/text for an event for a specific user using plugin templates.
     * Returns null if no enabled template/content is available.
     */
    public static function render_for_user(string $eventkey, \stdClass $touser, array $ctx): ?array {
        $tpl = manager::get_template_by_event($eventkey);
        if (!$tpl || empty($tpl->enabled)) {
            return null;
        }
        $lang = $touser->lang ?: '';
        $content = manager::get_lang_content($tpl->id, $lang); // robust fallback inside manager
        if (!$content) {
            return null;
        }

        $mustache = new \Mustache_Engine();
        $subject  = trim($mustache->render($content->subject ?? '', $ctx));
        $bodyhtml = trim($mustache->render($content->body ?? '',    $ctx));
        if ($subject === '' && $bodyhtml === '') {
            return null;
        }
        $bodytext = html_to_text($bodyhtml ?: '<p></p>');

        return [
            'subject'  => $subject,
            'bodyhtml' => $bodyhtml,
            'bodytext' => $bodytext,
        ];
    }
}
