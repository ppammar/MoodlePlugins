<?php
namespace local_cequens_sms;

defined('MOODLE_INTERNAL') || die();

class helper {

    /** Replace placeholders in template/message */
    public static function replace_placeholders(string $template, \stdClass $user, ?\stdClass $course = null): string {
        $fullname = fullname($user);

        // Prefer Arabic full name if present
        global $DB;
        $arabic = $DB->get_record_sql("SELECT d.data
                                         FROM {user_info_data} d
                                         JOIN {user_info_field} f ON f.id = d.fieldid
                                        WHERE d.userid = :uid AND f.shortname = :sn",
                                        ['uid' => $user->id, 'sn' => 'full_arabic_name']);
        if ($arabic && !empty($arabic->data)) {
            $fullname = $arabic->data;
        }

        $replacements = [
            '{{fullname}}' => $fullname,
            '{{username}}' => $user->username ?? '',
            '{{course}}'   => $course ? format_string($course->fullname) : '',
        ];

        // Custom profile field placeholders: {{profile_field_shortname}}
        if (preg_match_all('/{{profile_field_([a-zA-Z0-9_]+)}}/', $template, $m)) {
            foreach ($m[1] as $i => $shortname) {
                $val = $DB->get_record_sql("SELECT d.data
                                              FROM {user_info_data} d
                                              JOIN {user_info_field} f ON f.id = d.fieldid
                                             WHERE d.userid = :uid AND f.shortname = :sn",
                                             ['uid' => $user->id, 'sn' => $shortname]);
                $replacements[$m[0][$i]] = $val ? (string)$val->data : '';
            }
        }

        return strtr($template, $replacements);
    }

    /** Standardize local formats to digits-only country-code form (no +) */
    public static function standardize_msisdn(string $raw): ?string {
        $n = preg_replace('/\D+/', '', $raw);
        if ($n === '') { return null; }
        // Convert 05XXXXXXXX -> 9665XXXXXXXX
        if (preg_match('/^05\d{8}$/', $n)) {
            $n = '966' . substr($n, 1);
        }
        if (!preg_match('/^\d{10,15}$/', $n)) {
            return null;
        }
        return $n;
    }

    /** Send SMS to a Moodle user id (uses mobile_number custom profile field) */
    public static function send_sms(int $userid, ?int $courseid = null, string $context_message = ''): bool {
        global $DB;

        $user = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);

        // Fetch mobile_number custom field
        $rec = $DB->get_record_sql("SELECT d.data
                                       FROM {user_info_data} d
                                       JOIN {user_info_field} f ON f.id = d.fieldid
                                      WHERE d.userid = :uid AND f.shortname = 'mobile_number'",
                                      ['uid' => $userid]);
        $msisdn = $rec ? self::standardize_msisdn($rec->data) : null;
        if (!$msisdn) { return false; }

        $course = $courseid ? $DB->get_record('course', ['id' => $courseid]) : null;

        // Decide message: if context_message empty -> use registration template
        $message = $context_message;
        if ($context_message === 'Enrollment SMS triggered.') {
            $template = get_config('local_cequens_sms', 'templateenrol');
            $message = self::replace_placeholders((string)$template, $user, $course);
        } else if ($context_message === 'Password reset SMS triggered.') {
            $template = get_config('local_cequens_sms', 'templatereset');
            $message = self::replace_placeholders((string)$template, $user, null);
        } else if ($context_message === '' || $context_message === 'Registration SMS triggered.') {
            $template = get_config('local_cequens_sms', 'templatereg');
            $message = self::replace_placeholders((string)$template, $user, null);
        } // else: treat $context_message as a custom body already

        return self::send_and_log($msisdn, $message, $userid, $courseid);
    }

    /** Send SMS to a raw msisdn (digits only, with country code) */
    public static function send_sms_to_msisdn(string $msisdn, string $message): bool {
        $msisdn = self::standardize_msisdn($msisdn);
        if (!$msisdn) { return false; }
        return self::send_and_log($msisdn, $message, null, null);
    }

    /** Core send using Cequens and log result */
    protected static function send_and_log(string $msisdn, string $message, ?int $userid, ?int $courseid): bool {
        global $DB;

        $config = get_config('local_cequens_sms');
        $payload = [
            'senderName'  => (string)$config->sender,
            'messageType' => 'text',
            'shortURL'    => false,
            'messageText' => $message,
            'recipients'  => $msisdn,
        ];

        $ok = false;
        $status = 'unknown';

        try {
            $client = new \GuzzleHttp\Client();
            $res = $client->request('POST', (string)$config->apiurl, [
                'headers' => [
                    'accept' => 'application/json',
                    'content-type' => 'application/json',
                    'Authorization' => 'Bearer ' . (string)$config->apikey,
                ],
                'json' => $payload,
                'timeout' => 15,
            ]);
            $status = 'HTTP ' . $res->getStatusCode();
            $ok = ($res->getStatusCode() >= 200 && $res->getStatusCode() < 300);
        } catch (\Throwable $e) {
            $status = 'Error: ' . $e->getMessage();
            $ok = false;
        }

        // Log
        $DB->insert_record('local_cequens_sms_logs', (object)[
            'userid'      => $userid,
            'courseid'    => $courseid,
            'phone'       => $msisdn,
            'message'     => $message,
            'status'      => $status,
            'timecreated' => time(),
        ]);

        return $ok;
    }
}
