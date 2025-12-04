<?php
defined('MOODLE_INTERNAL') || die();

function local_cequens_sms_extend_navigation_course($navigation, $course, $context) {
    if (has_capability('moodle/course:update', $context)) {
        $url = new moodle_url('/local/cequens_sms/course_sms.php', ['id' => $course->id]);
        $navigation->add(
            get_string('sendsms', 'local_cequens_sms'), 
            $url, 
            navigation_node::TYPE_CUSTOM, 
            null, 
            null, 
            new pix_icon('i/message', '')
        );
    }
}
