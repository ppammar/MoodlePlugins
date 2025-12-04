<?php
namespace local_emailtemplate\local;

defined('MOODLE_INTERNAL') || die();

class manager {

    public static function get_template_by_event(string $eventname): ?\stdClass {
        global $DB;
        $rec = $DB->get_record('local_emailtmpl', ['eventname' => $eventname], '*', IGNORE_MISSING);
        return $rec ?: null; // ensure null, not false
    }

    public static function get_template_by_id(int $id): ?\stdClass {
        global $DB;
        $rec = $DB->get_record('local_emailtmpl', ['id' => $id], '*', IGNORE_MISSING);
        return $rec ?: null; // ensure null, not false
    }

    public static function create_or_update_template(?int $id, string $eventname, int $enabled, int $usefallback): int {
        global $DB;
        $now = time();
        if ($id) {
            $rec = $DB->get_record('local_emailtmpl', ['id' => $id], '*', MUST_EXIST);
            $rec->eventname = $eventname;
            $rec->enabled = $enabled;
            $rec->usefallback = $usefallback;
            $rec->timemodified = $now;
            $DB->update_record('local_emailtmpl', $rec);
            return $rec->id;
        } else {
            $rec = (object)[
                'eventname' => $eventname,
                'enabled' => $enabled,
                'usefallback' => $usefallback,
                'timecreated' => $now,
                'timemodified' => $now
            ];
            return $DB->insert_record('local_emailtmpl', $rec);
        }
    }

    public static function upsert_lang_content(int $templateid, string $lang, string $subject, string $body, int $format = FORMAT_HTML): void {
        global $DB;
        $now = time();
        $existing = $DB->get_record('local_emailtmpl_lang', ['templateid' => $templateid, 'lang' => $lang]);
        if ($existing) {
            $existing->subject = $subject;
            $existing->body = $body;
            $existing->format = $format;
            $existing->timemodified = $now;
            $DB->update_record('local_emailtmpl_lang', $existing);
        } else {
            $rec = (object)[
                'templateid' => $templateid,
                'lang' => $lang,
                'subject' => $subject,
                'body' => $body,
                'format' => $format,
                'timecreated' => $now,
                'timemodified' => $now
            ];
            $DB->insert_record('local_emailtmpl_lang', $rec);
        }
    }

    /**
     * Robust language resolution:
     *  exact → parent (e.g. ar_sa→ar) → site default → site default parent → en → any available row.
     */
    public static function get_lang_content(int $templateid, string $lang): ?\stdClass {
        global $DB, $CFG;

        $candidates = [];

        // 1) Exact preferred language (from caller).
        if (!empty($lang)) {
            $candidates[] = $lang;

            // 2) Parent of preferred language.
            if (strpos($lang, '_') !== false) {
                $parent = substr($lang, 0, strpos($lang, '_'));
                if ($parent && $parent !== $lang) {
                    $candidates[] = $parent;
                }
            }
        }

        // 3) Site default language.
        if (!empty($CFG->lang)) {
            if (!in_array($CFG->lang, $candidates, true)) {
                $candidates[] = $CFG->lang;
            }
            if (strpos($CFG->lang, '_') !== false) {
                $parent = substr($CFG->lang, 0, strpos($CFG->lang, '_'));
                if ($parent && !in_array($parent, $candidates, true)) {
                    $candidates[] = $parent;
                }
            }
        }

        // 4) English fallback.
        if (!in_array('en', $candidates, true)) {
            $candidates[] = 'en';
        }

        // Try each candidate in order.
        foreach ($candidates as $code) {
            $rec = $DB->get_record('local_emailtmpl_lang', ['templateid' => $templateid, 'lang' => $code]);
            if ($rec) {
                return $rec;
            }
        }

        // 5) Last resort: ANY language row for this template (stable by id).
        $any = $DB->get_record_sql(
            "SELECT * FROM {local_emailtmpl_lang}
              WHERE templateid = :tid
           ORDER BY id ASC",
            ['tid' => $templateid],
            IGNORE_MULTIPLE
        );

        return $any ?: null;
    }

    public static function delete_template(int $id): void {
        global $DB;
        $DB->delete_records('local_emailtmpl_lang', ['templateid' => $id]);
        $DB->delete_records('local_emailtmpl', ['id' => $id]);
    }

    public static function list_templates(): array {
        global $DB;
        return $DB->get_records('local_emailtmpl', null, 'eventname ASC');
    }

    public static function event_choices(): array {
        return [
            '\core\event\user_created' => get_string('event_user_created', 'local_emailtemplate'),
            '\core\event\user_enrolled' => get_string('event_user_enrolled', 'local_emailtemplate'),
            '\core\event\course_completed' => get_string('event_course_completed', 'local_emailtemplate'),
            '\mod_certificate\event\certificate_issued' => get_string('event_certificate_issued', 'local_emailtemplate'),
	    '\core\event\user_email_change_requested' => get_string('event_user_email_change_requested', 'local_emailtemplate'),
	    '\core\analytics\target\no_teaching' => get_string('event_analytics_no_teaching', 'local_emailtemplate'),
            // '\core\event\user_password_reset_requested' => get_string('event_user_password_reset_requested', 'local_emailtemplate'),
        ];
    }

    public static function clone_template(int $id): int {
        global $DB;
        $now = time();
        $tpl = $DB->get_record('local_emailtmpl', ['id' => $id], '*', MUST_EXIST);
        $new = clone $tpl;
        unset($new->id);
        $new->eventname = $tpl->eventname . '_copy_' . $now;
        $new->timecreated = $now;
        $new->timemodified = $now;
        $newid = $DB->insert_record('local_emailtmpl', $new);

        $langs = $DB->get_records('local_emailtmpl_lang', ['templateid' => $id]);
        foreach ($langs as $l) {
            $rec = (object)[
                'templateid' => $newid,
                'lang' => $l->lang,
                'subject' => $l->subject,
                'body' => $l->body,
                'format' => $l->format,
                'timecreated' => $now,
                'timemodified' => $now
            ];
            $DB->insert_record('local_emailtmpl_lang', $rec);
        }
        return $newid;
    }
}

