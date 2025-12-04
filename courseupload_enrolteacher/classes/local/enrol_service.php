<?php
namespace local_courseupload_enrolteacher\local;

defined('MOODLE_INTERNAL') || die();

use context_course;
use context_system;

/**
 * Enrolment service: reads course custom field `editingteacher_email`
 * and enrols that user via manual enrol plugin with role 'editingteacher'.
 */
class enrol_service {

    /** @var string Custom field shortname to read on course. */
    public const CF_SHORTNAME = 'editingteacher_email';

    /**
     * Process a single course: fetch teacher email from custom field and enrol.
     *
     * @param int $courseid
     * @param int $triggeruserid
     * @return void
     */
    public static function process_course(int $courseid, int $triggeruserid = 0): void {
        global $DB;

        // Get custom field value.
        $email = trim((string) self::get_course_customfield_value($courseid, self::CF_SHORTNAME));
        if ($email === '') {
            return; // Nothing to do.
        }

        // Validate email format.
        if (!validate_email($email)) {
            self::log_event($courseid, 0, $email, 'failed', 'invalidemail', 'editingteacher');
            return;
        }

	// Resolve user by email (existing user).
	/*
        $user = $DB->get_record('user', ['email' => $email, 'deleted' => 0], '*', IGNORE_MULTIPLE);
        if (!$user) {
            self::log_event($courseid, 0, $email, 'failed', 'usernotfound', 'editingteacher');
            return;
	}
	*/
	$user = \core_user::get_user_by_email($email);
	if (!$user || !empty($user->deleted) || !empty($user->suspended)) {
	    self::log_event($courseid, 0, $email, 'failed', 'usernotfound', 'editingteacher');
	    return;
	}	
	
	/*
        // Capability guard (best-effort using event user if present).
        $coursectx = context_course::instance($courseid, IGNORE_MISSING);
        if ($coursectx && $triggeruserid > 0) {
            $canmanage = has_capability('local/courseupload_enrolteacher:manageenrolments', context_system::instance(), $triggeruserid);
            $canenrol  = has_capability('enrol/manual:enrol', $coursectx, $triggeruserid);
            if (!$canmanage || !$canenrol) {
                self::log_event($courseid, $user->id, $email, 'failed', 'capabilitymissing', 'editingteacher', $user->username ?? '');
                return;
            }
        }
	 */
	$coursectx = \context_course::instance($courseid, IGNORE_MISSING);

        // Determine role to use.
        $roleshort = 'editingteacher';
        $fallback = get_config('local_courseupload_enrolteacher', 'fallbackroleshortname');
        $role = self::get_role_by_shortname($roleshort) ?? self::get_role_by_shortname($fallback ?: $roleshort);

        if (!$role) {
            self::log_event($courseid, $user->id, $email, 'failed', 'rolenotfound', $roleshort, $user->username ?? '');
            return;
        }

        // Ensure manual enrol plugin is available.
        $manual = enrol_get_plugin('manual');
        if (!$manual) {
            self::log_event($courseid, $user->id, $email, 'failed', 'manualplugindisabled', $roleshort, $user->username ?? '');
            return;
        }

        // Course record needed by add_instance.
        $course = get_course($courseid);

        // Find or create manual enrol instance.
        $instance = null;
        $instances = enrol_get_instances($courseid, true);
        foreach ($instances as $inst) {
            if ($inst->enrol === 'manual') {
                $instance = $inst;
                break;
            }
        }
        if (!$instance) {
            $instanceid = $manual->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED]);
            $instances = enrol_get_instances($courseid, true);
            foreach ($instances as $inst) {
                if ((int)$inst->id === (int)$instanceid) {
                    $instance = $inst;
                    break;
                }
            }
        }
        if (!$instance) {
            self::log_event($courseid, $user->id, $email, 'failed', 'couldnotcreatemanualinstance', $roleshort, $user->username ?? '');
            return;
        }

        // Idempotency: if already has the role at course context, skip.
        if (user_has_role_assignment($user->id, $role->id, $coursectx->id)) {
            self::log_event($courseid, $user->id, $email, 'skipped', 'alreadyhasrole', $roleshort, $user->username ?? '');
            self::maybe_clear_customfield($courseid);
            return;
        }

        // If user already enrolled in this instance, just ensure role assignment.
        $uexists = $DB->record_exists('user_enrolments', ['enrolid' => $instance->id, 'userid' => $user->id]);
        if ($uexists) {
            // Assign role if missing (enrol_user would also handle role, but this is safe).
            role_assign($role->id, $user->id, $coursectx->id, 'enrol_manual', $instance->id);
        } else {
            // Fresh enrolment with target role.
            $manual->enrol_user($instance, $user->id, $role->id);
        }

        self::log_event($courseid, $user->id, $email, 'success', '', $role->shortname, $user->username ?? '');

        // Optionally clear custom field to avoid re-processing.
        self::maybe_clear_customfield($courseid);
    }

/**
 * Get course custom field value by shortname.
 *
 * @param int $courseid
 * @param string $shortname
 * @return string|null
 */
protected static function get_course_customfield_value(int $courseid, string $shortname): ?string {
    /** @var \core_course\customfield\course_handler $handler */
    $handler = \core_course\customfield\course_handler::create();

    // Get all field controllers for the course handler.
    $fields = $handler->get_fields();
    if (empty($fields)) {
        return null;
    }

    // Get data controllers (value holders) for this specific course instance.
    $datacontrollers = \core_customfield\api::get_instance_fields_data($fields, $courseid);

    foreach ($datacontrollers as $data) {
        $field = $data->get_field();
        if ($field && $field->get('shortname') === $shortname) {
            $value = $data->get_value();
            return is_string($value) ? trim($value) : trim((string)$value);
        }
    }
    return null;
}


/**
 * Clear the custom field after processing (optional).
 *
 * @param int $courseid
 * @return void
 */
protected static function maybe_clear_customfield(int $courseid): void {
    if (!get_config('local_courseupload_enrolteacher', 'clearcustomfield')) {
        return;
    }

    try {
        $handler = \core_course\customfield\course_handler::create();
        $fields = $handler->get_fields();
        if (empty($fields)) {
            return;
        }

        // Get data controllers for this course.
        $datacontrollers = \core_customfield\api::get_instance_fields_data($fields, $courseid);

        foreach ($datacontrollers as $data) {
            $field = $data->get_field();
            if ($field && $field->get('shortname') === self::CF_SHORTNAME) {
                // Correct API for 4.4: set property 'value' then save.
                $data->set('value', '');
                $data->save();
                break;
            }
        }
    } catch (\Throwable $e) {
        // Never abort the main flow from here.
        debugging('local_courseupload_enrolteacher: clearcustomfield failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
    }
}

    /**
     * Find role by shortname.
     *
     * @param string $shortname
     * @return \stdClass|null
     */
    protected static function get_role_by_shortname(string $shortname): ?\stdClass {
        global $DB;
        $shortname = trim($shortname);
        if ($shortname === '') {
            return null;
        }
        return $DB->get_record('role', ['shortname' => $shortname]) ?: null;
    }

    /**
     * Write a structured event to the standard logs.
     *
     * @param int $courseid
     * @param int $userid
     * @param string $email
     * @param string $status  success|failed|skipped
     * @param string $reason  reason key (optional)
     * @param string $roleshortname
     * @param string $username
     * @return void
     */
    protected static function log_event(int $courseid, int $userid, string $email, string $status,
                                        string $reason = '', string $roleshortname = 'editingteacher', string $username = ''): void {
        $ctx = context_course::instance($courseid, IGNORE_MISSING) ?: context_system::instance();

        $event = \local_courseupload_enrolteacher\event\editingteacher_enrolled::create([
            'context' => $ctx,
            'objectid' => $courseid,
            'relateduserid' => $userid ?: null,
            'other' => [
                'email' => $email,
                'status' => $status,
                'reason' => $reason,
                'roleshortname' => $roleshortname,
                'username' => $username,
            ],
        ]);
        $event->trigger();
    }
}
