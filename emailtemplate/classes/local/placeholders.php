<?php
namespace local_emailtemplate\local;

defined('MOODLE_INTERNAL') || die();

class placeholders {

    /**
     * Returns a map of placeholder => label for the given event.
     * Used by the edit UI to show "Available placeholders".
     */
    public static function list_for_event(string $eventname): array {
        $base = [
            // Site
            '{{site.fullname}}'        => 'Site name',
            '{{site.shortname}}'       => 'Site short name',
            '{{site.url}}'             => 'Site URL',

            // User (core fields)
            '{{user.id}}'              => 'User ID',
            '{{user.username}}'        => 'Username',
            '{{user.idnumber}}'        => 'User ID number',
            '{{user.firstname}}'       => 'First name',
            '{{user.lastname}}'        => 'Last name',
            '{{user.email}}'           => 'Email',
            '{{user.city}}'            => 'City',
            '{{user.country}}'         => 'Country',
            '{{user.department}}'      => 'Department',
            '{{user.institution}}'     => 'Institution',
            '{{user.lang}}'            => 'User language',
            '{{user.timezone}}'        => 'User timezone',

            // Links
            '{{link.site}}'            => 'Link: Site home',
            '{{link.login}}'           => 'Link: Login page',
            '{{link.forgotpassword}}'  => 'Link: Reset password',
        ];

        // User custom profile fields (names only here).
        foreach (self::get_custom_user_field_names() as $shortname => $label) {
            $base["{{user.custom.$shortname}}"] = "User profile field: $label";
        }

        // Course placeholders for course-related events.
        if (in_array($eventname, [
            '\core\event\user_enrolled',
            '\core\event\user_enrolment_created',
            '\core\event\course_completed',
            '\mod_certificate\event\certificate_issued'
        ], true)) {
            $base += [
                '{{course.id}}'            => 'Course ID',
                '{{course.fullname}}'      => 'Course full name',
                '{{course.shortname}}'     => 'Course short name',
                '{{course.idnumber}}'      => 'Course ID number',
                '{{course.category.name}}' => 'Course category name',
                '{{course.startdate}}'     => 'Course start date (formatted)',
                '{{course.enddate}}'       => 'Course end date (formatted)',
                '{{course.url}}'           => 'Link: Course page',
            ];
            foreach (self::get_custom_course_field_names() as $shortname => $label) {
                $base["{{course.custom.$shortname}}"] = "Course custom field: $label";
            }
            $base['{{link.course}}'] = 'Link: Course page';
        }

        // Certificate-specific.
        if ($eventname === '\mod_certificate\event\certificate_issued') {
            $base['{{certificate.name}}'] = 'Certificate name';
        }

        // Enrolment extras.
        if ($eventname === '\core\event\user_enrolled' || $eventname === '\core\event\user_enrolment_created') {
            $base += [
                '{{enrol.method}}'         => 'Enrolment method (e.g. manual, self)',
                '{{enrol.role.shortname}}' => 'Enrolled role shortname',
                '{{enrol.role.name}}'      => 'Enrolled role name',
                '{{enrol.startdate}}'      => 'Enrolment start date (formatted)',
                '{{enrol.enddate}}'        => 'Enrolment end date (formatted)',
            ];
        }

	if ($eventname === '\core\event\user_email_change_requested') {
	    $base += [
		'{{user.fullname}}'    => 'User full name',
		'{{user.email_old}}'   => 'Old email address',
		'{{user.email_new}}'   => 'New email address (pending confirmation)',
		'{{link.confirm}}'     => 'Confirmation link',
		'{{link.profile}}'     => 'User profile link',
		'{{support.email}}'    => 'Support email address',
		'{{link.login}}'       => 'Login page',
	    ];
	}	
        if ($eventname === '\core\analytics\target\no_teaching') {
	    $base += [
		'{{course.fullname}}'    => 'Course full name',
		'{{course.shortname}}'   => 'Course short name',
		'{{insight.message}}'    => 'Insight message (noteachinginfomessage)',
		'{{insight.url}}'        => 'Insights URL',
            ];
        }
        // Password reset virtual event placeholders (if you added that flow).
        if ($eventname === '\core\event\user_password_reset_requested') {
            $base += [
                '{{link.reset}}'            => 'Password reset link',
                '{{reset.expires_minutes}}' => 'Password reset expires in minutes',
            ];
        }

        return $base;
    }

    /**
     * Build the Mustache context from an event.
     */
    public static function context_from_event(\core\event\base $event): array {
        global $CFG, $SITE, $DB;

        $siteurl = $CFG->wwwroot;
        $ctx = [
            'site' => [
                'fullname'  => format_string($SITE->fullname),
                'shortname' => format_string($SITE->shortname),
                'url'       => $siteurl,
            ],
            'link' => [
                'site'           => $siteurl,
                'login'          => $siteurl . '/login/index.php',
                'forgotpassword' => $siteurl . '/login/forgot_password.php',
            ],
        ];

        $data = $event->get_data();

        // User (related user preferred, fallback to actor).
        $userid = $data['relateduserid'] ?? $data['userid'] ?? null;
        if ($userid) {
            $user = $DB->get_record('user', ['id' => $userid],
                'id,username,idnumber,firstname,lastname,email,city,country,department,institution,lang,timezone', IGNORE_MISSING);
            if ($user) {
                $ctx['user'] = [
                    'id'         => (int)$user->id,
                    'username'   => (string)$user->username,
                    'idnumber'   => (string)$user->idnumber,
                    'firstname'  => (string)$user->firstname,
                    'lastname'   => (string)$user->lastname,
                    'email'      => (string)$user->email,
                    'city'       => (string)$user->city,
                    'country'    => (string)$user->country,
                    'department' => (string)$user->department,
                    'institution'=> (string)$user->institution,
                    'lang'       => (string)$user->lang,
                    'timezone'   => (string)$user->timezone,
                ];

                // Custom user profile fields.
                require_once($CFG->dirroot . '/user/profile/lib.php');
                $custom = profile_user_record($user->id, false);
                if ($custom) {
                    $ctx['user']['custom'] = [];
                    foreach ($custom as $shortname => $value) {
                        $ctx['user']['custom'][$shortname] = is_scalar($value) ? (string)$value : '';
                    }
                }
            }
        }

        // Course (if present).
        $courseid = $data['courseid'] ?? null;
        if ($courseid) {
            $course = $DB->get_record('course', ['id' => $courseid],
                'id,fullname,shortname,idnumber,category,startdate,enddate', IGNORE_MISSING);
            if ($course) {
                $catname = '';
                if (!empty($course->category)) {
                    $cat = $DB->get_record('course_categories', ['id' => $course->category], 'id,name', IGNORE_MISSING);
                    if ($cat) {
                        $catname = format_string($cat->name);
                    }
                }

                $ctx['course'] = [
                    'id'           => (int)$course->id,
                    'fullname'     => format_string($course->fullname),
                    'shortname'    => format_string($course->shortname),
                    'idnumber'     => (string)$course->idnumber,
                    'category'     => ['name' => $catname],
                    'startdate'    => $course->startdate ? userdate($course->startdate) : '',
                    'enddate'      => $course->enddate ? userdate($course->enddate) : '',
                    'url'          => $siteurl . '/course/view.php?id=' . (int)$course->id,
                ];

                $ctx['link']['course'] = $ctx['course']['url'];

                // Course custom fields.
                $ctx['course']['custom'] = self::get_course_custom_field_values($course->id);
            }
        }

        // Certificate (example).
        if ($event->eventname === '\mod_certificate\event\certificate_issued' && !empty($data['objectid'])) {
            if (\core\component::get_component_directory('mod_certificate')) {
                $cert = $DB->get_record('certificate', ['id' => $data['objectid']], 'id,name', IGNORE_MISSING);
                if ($cert) {
                    $ctx['certificate'] = ['name' => format_string($cert->name)];
                }
            }
        }

        // Enrolment details (only for enrol events).
        if ($event->eventname === '\core\event\user_enrolled' || $event->eventname === '\core\event\user_enrolment_created') {
            $ueid = $data['objectid'] ?? null; // user_enrolments.id
            if ($ueid) {
                $ue = $DB->get_record('user_enrolments', ['id' => $ueid], 'id,userid,enrolid,timestart,timeend', IGNORE_MISSING);
                if ($ue) {
                    $enrol = $DB->get_record('enrol', ['id' => $ue->enrolid], 'id,enrol,roleid', IGNORE_MISSING);
                    $role = null;
                    if ($enrol && !empty($enrol->roleid)) {
                        $role = $DB->get_record('role', ['id' => $enrol->roleid], 'id,shortname,name', IGNORE_MISSING);
                    }
                    $ctx['enrol'] = [
                        'method' => $enrol ? (string)$enrol->enrol : '',
                        'role'   => [
                            'shortname' => $role->shortname ?? '',
                            'name'      => $role->name ?? '',
                        ],
                        'startdate' => $ue->timestart ? userdate($ue->timestart) : '',
                        'enddate'   => $ue->timeend ? userdate($ue->timeend) : '',
                    ];
                }
            }
        }

        return $ctx;
    }

    // ---------- Helpers ----------

    /**
     * Get list of custom user profile field shortnames => labels.
     */
    protected static function get_custom_user_field_names(): array {
        global $DB;
        $out = [];
        if ($DB->get_manager()->table_exists('user_info_field')) {
            $fields = $DB->get_records('user_info_field', null, 'id ASC', 'id,shortname,name');
            foreach ($fields as $f) {
                $out[$f->shortname] = format_string($f->name);
            }
        }
        return $out;
    }

    /**
     * Get list of custom course field shortnames => labels (via category join).
     * customfield_field does NOT have component/area; those live in customfield_category.
     */
    protected static function get_custom_course_field_names(): array {
        global $DB;
        $out = [];
        if ($DB->get_manager()->table_exists('customfield_field')
            && $DB->get_manager()->table_exists('customfield_category')) {

            $sql = "SELECT f.shortname, f.name
                      FROM {customfield_field} f
                      JOIN {customfield_category} c ON c.id = f.categoryid
                     WHERE c.component = :cmp AND c.area = :area
                  ORDER BY f.id ASC";
            $params = ['cmp' => 'core_course', 'area' => 'course'];

            $fields = $DB->get_records_sql($sql, $params);
            foreach ($fields as $f) {
                $out[$f->shortname] = format_string($f->name);
            }
        }
        return $out;
    }

    /**
     * Actual values for course custom fields for a specific course instance.
     * Returns array: ['shortname' => 'value', ...]
     */
    protected static function get_course_custom_field_values(int $courseid): array {
        global $DB;
        $values = [];

        if ($DB->get_manager()->table_exists('customfield_field')
            && $DB->get_manager()->table_exists('customfield_category')
            && $DB->get_manager()->table_exists('customfield_data')) {

            $sql = "SELECT f.shortname, d.value
                      FROM {customfield_field} f
                      JOIN {customfield_category} c ON c.id = f.categoryid
                 LEFT JOIN {customfield_data} d ON d.fieldid = f.id AND d.instanceid = :cid
                     WHERE c.component = :cmp AND c.area = :area";
            $params = ['cid' => $courseid, 'cmp' => 'core_course', 'area' => 'course'];

            $recs = $DB->get_records_sql($sql, $params);
            foreach ($recs as $r) {
                $values[$r->shortname] = (string)($r->value ?? '');
            }
        }
        return $values;
    }
}
