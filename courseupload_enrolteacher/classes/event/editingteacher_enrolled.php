<?php
namespace local_courseupload_enrolteacher\event;

defined('MOODLE_INTERNAL') || die();

/**
 * Event emitted when plugin processes an editingteacher enrolment (success/failed/skipped).
 */
class editingteacher_enrolled extends \core\event\base {

    protected function init() {
        $this->data['crud'] = 'c'; // Create-like.
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['objecttable'] = 'course';
    }

    public static function get_name() {
        return get_string('event:editingteacher_enrolled', 'local_courseupload_enrolteacher');
    }

    public function get_description() {
        $other = (array)$this->other;
        $status = $other['status'] ?? 'unknown';
        $email  = $other['email'] ?? '';
        $role   = $other['roleshortname'] ?? '';
        $reason = $other['reason'] ?? '';
        return "Editing teacher enrol processing ($status) for email '{$email}' with role '{$role}' on course id {$this->objectid}. Reason: {$reason}";
    }

    public function get_url() {
        return new \moodle_url('/course/view.php', ['id' => $this->objectid]);
    }

    public static function get_objectid_mapping() {
        // Maps to course table.
        return ['db' => 'course', 'restore' => 'course'];
    }

    public static function get_other_mapping() {
        // No restore mapping for 'other'.
        return false;
    }
}
