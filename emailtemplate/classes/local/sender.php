<?php
// File: local/emailtemplate/classes/local/sender.php
namespace local_emailtemplate\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Event-driven sender (plugin-only, no core edits).
 * Uses email_to_user() directly to avoid message processor issues.
 */
class sender {

    /**
     * Entry point from event observers.
     */
    public static function maybe_send(\core\event\base $event): void {
        global $DB, $CFG, $SITE;

        $eventname = $event->eventname;

        // ---- Normalise enrol event names so one template key is used in UI.
        $templatename = $eventname;
        if ($eventname === '\\core\\event\\user_enrolment_created') {
            $templatename = '\\core\\event\\user_enrolled'; // Re-use the same "User enrolled" template.
        }

        // ===== Special handling for user_created (SSO/auto-created users) =====
        if ($eventname === '\\core\\event\\user_created') {
            // Skip if admin explicitly asked Moodle to notify (manual create / upload users).
            $manualnotify = optional_param('createpassword', 0, PARAM_BOOL);
            $bulknotify   = optional_param('mailpassword', 0, PARAM_BOOL);
            if ($manualnotify || $bulknotify) {
                return;
            }

            // Get the created user (FULL record to avoid fullname() warnings).
            $data = $event->get_data();
            $userid = $data['relateduserid'] ?? $data['userid'] ?? null;
            if (!$userid) {
                return;
            }
            $user = $DB->get_record('user', ['id' => $userid], '*', IGNORE_MISSING);
            if (!$user || !\core_user::is_real_user($user->id)) {
                return;
            }

            // Check site setting: which auth methods should get a welcome.
            $conf = get_config('local_emailtemplate');
            $selected = [];
            if (!empty($conf->welcomeauths)) {
                $selected = is_array($conf->welcomeauths)
                    ? $conf->welcomeauths
                    : array_filter(array_map('trim', explode(',', (string)$conf->welcomeauths)));
            }
            if (!empty($selected) && !in_array($user->auth, $selected, true)) {
                return;
            }

            // Build context (no password here for SSO-created accounts).
            $ctx = [
                'site' => [
                    'fullname'  => format_string($SITE->fullname),
                    'url'       => $CFG->wwwroot,
                ],
                'user' => [
                    'id'        => $user->id,
                    'username'  => $user->username ?? '',
                    'firstname' => $user->firstname ?? '',
                    'lastname'  => $user->lastname ?? '',
                    'email'     => $user->email ?? '',
                    'auth'      => $user->auth ?? '',
                ],
                'link' => [
                    'login'          => $CFG->wwwroot . '/login/index.php',
                    'forgotpassword' => $CFG->wwwroot . '/login/forgot_password.php',
                ],
            ];

            self::send_using_template('\\core\\event\\user_created', $ctx, $user);
            return;
        }

        // ===== Handle enrolment events (manual/self/cohort/etc.) =====
        if ($templatename === '\\core\\event\\user_enrolled') {
            // Only skip if the manual enrol popup explicitly asked core to send its own welcome.
            $manualwelcomeflag = optional_param('sendcoursewelcomemessage', 0, PARAM_BOOL);
            if ($manualwelcomeflag) {
                return;
            }
            // Proceed to send for all other enrolment paths, including when core welcome is off.
        }

        // ===== Resolve template (do NOT check content here; recipient language fallback happens later) =====
        $tpl = manager::get_template_by_event($templatename);
        if (!$tpl || empty($tpl->enabled)) {
            return;
        }

        // ===== Build context from event =====
        $ctx = placeholders::context_from_event($event);

        // ===== Recipient (prefer related user) =====
        $data = $event->get_data();
        $touserid = $data['relateduserid'] ?? $data['userid'] ?? null;
        if (!$touserid) {
            return;
        }
        // FULL record to avoid fullname() warnings.
        $touser = $DB->get_record('user', ['id' => $touserid], '*', IGNORE_MISSING);
        if (!$touser || !\core_user::is_real_user($touser->id)) {
            return;
        }

        // ===== Send using recipient's language with robust fallback =====
        self::send_using_template($templatename, $ctx, $touser);
    }

    /**
     * Render subject/body for $eventname using DB template and send via email_to_user().
     * Resolves language content based on the recipient's language,
     * with robust fallback in manager::get_lang_content().
     *
     * @param string    $eventname Template key to use (e.g. \core\event\user_enrolled)
     * @param array     $ctx       Mustache context
     * @param \stdClass $touser    Recipient user record
     */
    protected static function send_using_template(string $eventname, array $ctx, \stdClass $touser): void {
        global $SITE;

        $tpl = manager::get_template_by_event($eventname);
        if (!$tpl || empty($tpl->enabled)) {
            return;
        }

        // Use the recipient's language ONLY; manager handles exact→parent→site default→en→any.
        $lang = $touser->lang ?: '';
        $content = manager::get_lang_content($tpl->id, $lang);
        if (!$content) {
            return; // No content stored at all for this template.
        }

        $mustache = new \Mustache_Engine();

        $subject  = trim($mustache->render($content->subject, $ctx));
        $bodyhtml = trim($mustache->render($content->body,    $ctx));

        if ($subject === '') {
            $subject = format_string($SITE->fullname) . ': ' . get_string('notification', 'moodle');
        }
        if ($bodyhtml === '') {
            $bodyhtml = '<p>' . get_string('notification', 'moodle') . '</p>';
        }

        // Ensure required name fields exist on both users to avoid fullname() warnings.
        $noreply = \core_user::get_noreply_user();
        self::ensure_fullname_fields($noreply);
        self::ensure_fullname_fields($touser);

        $support = \core_user::get_support_user();

        // Guard for missing/invalid recipient email.
        if (empty($touser->email) || !validate_email($touser->email)) {
            debugging('local_emailtemplate: skip send, recipient has no valid email (userid=' . $touser->id . ')', DEBUG_DEVELOPER);
            return;
        }

        email_to_user(
            $touser,
            $noreply,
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
     * Make sure the four extra name fields exist to satisfy fullname().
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
