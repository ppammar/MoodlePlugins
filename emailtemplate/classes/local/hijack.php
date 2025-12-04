<?php
namespace local_emailtemplate\local;

defined('MOODLE_INTERNAL') || die();

class hijack {

    /**
     * Try to send using a recipient ID (loads full user from DB).
     *
     * @param string        $eventname Template key (e.g. \core\event\course_completed)
     * @param array         $context   Mustache context data
     * @param int|null      $touserid  Recipient user id
     * @param \stdClass|null $fromuser Optional from user (defaults to noreply)
     * @return bool True if custom email was sent
     */
    public static function try_send(string $eventname, array $context, ?int $touserid, ?\stdClass $fromuser = null): bool {
        global $DB;

        $tpl = manager::get_template_by_event($eventname);
        if (!$tpl || empty($tpl->enabled)) {
            return false;
        }

        if (empty($touserid)) {
            return false;
        }
        $touser = $DB->get_record('user', ['id' => $touserid], '*', IGNORE_MISSING);
        if (!$touser || !\core_user::is_real_user($touser->id)) {
            return false;
        }

        return self::render_and_send($tpl, $context, $touser, $fromuser);
    }

    /**
     * Try to send using an explicit recipient user object (e.g. $tempuser with a new email).
     *
     * @param string         $eventname
     * @param array          $context
     * @param \stdClass      $touser
     * @param \stdClass|null $fromuser
     * @return bool
     */
    public static function try_send_to_user(string $eventname, array $context, \stdClass $touser, ?\stdClass $fromuser = null): bool {
        $tpl = manager::get_template_by_event($eventname);
        if (!$tpl || empty($tpl->enabled)) {
            return false;
        }
        if (!$touser || empty($touser->id) || !\core_user::is_real_user($touser->id)) {
            return false;
        }

        return self::render_and_send($tpl, $context, $touser, $fromuser);
    }

    /**
     * Shared render+send using email_to_user() (bypasses message processors).
     * Uses recipient's language with robust fallback handled in manager::get_lang_content().
     *
     * @param \stdClass      $tpl
     * @param array          $context
     * @param \stdClass      $touser
     * @param \stdClass|null $fromuser
     * @return bool
     */
    protected static function render_and_send(\stdClass $tpl, array $context, \stdClass $touser, ?\stdClass $fromuser = null): bool {
        global $SITE;

        // Resolve language from recipient only; let manager handle fallbacks:
        // exact → parent → site default → parent → en → any available.
        $lang = $touser->lang ?: '';
        $content = manager::get_lang_content($tpl->id, $lang);
        if (!$content) {
            return false; // No language rows at all for this template.
        }

        // Render Mustache.
        $mustache = new \Mustache_Engine();
        $subject  = trim($mustache->render($content->subject ?? '', $context));
        $bodyhtml = trim($mustache->render($content->body ?? '',    $context));

        if ($subject === '') {
            $subject = format_string($SITE->fullname) . ': ' . get_string('notification', 'moodle');
        }
        if ($bodyhtml === '') {
            $bodyhtml = '<p>' . get_string('notification', 'moodle') . '</p>';
        }

        // Ensure name fields exist (prevents fullname() debug warnings).
        $noreply = \core_user::get_noreply_user();
        self::ensure_fullname_fields($noreply);
        self::ensure_fullname_fields($touser);
        if ($fromuser) {
            self::ensure_fullname_fields($fromuser);
        }

        // Validate recipient email (common issue with SSO-provisioned accounts).
        if (empty($touser->email) || !validate_email($touser->email)) {
            debugging('local_emailtemplate: skip send, invalid recipient email for userid=' . ($touser->id ?? 0), DEBUG_DEVELOPER);
            return false;
        }

        $support  = \core_user::get_support_user();
        $fromuser = $fromuser ?: $noreply;

        return (bool) email_to_user(
            $touser,
            $fromuser,
            $subject,
            html_to_text($bodyhtml),
            $bodyhtml,
            '',
            '',
            true,
            $support->email ?? null,
            $support->email ? fullname($support) : null
        );
    }

    /**
     * Provide the extra name fields to satisfy fullname().
     *
     * @param \stdClass $u
     * @return void
     */
    protected static function ensure_fullname_fields(\stdClass &$u): void {
        foreach (['firstnamephonetic','lastnamephonetic','middlename','alternatename'] as $f) {
            if (!property_exists($u, $f)) {
                $u->$f = '';
            }
        }
        foreach (['firstname','lastname'] as $f) {
            if (!property_exists($u, $f)) {
                $u->$f = '';
            }
        }
    }
}
