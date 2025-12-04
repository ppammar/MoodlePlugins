<?php
defined('MOODLE_INTERNAL') || die();

function local_success_rate_extend_navigation_course($navigation, $course, $context) {
    if (has_capability('local/success_rate:manage', $context)) {
        $url = new moodle_url('/local/success_rate/mapping.php', ['courseid' => $course->id]);
        $node = navigation_node::create(
            get_string('mapping', 'local_success_rate'),
            $url,
            navigation_node::TYPE_SETTING,
            null,
            'successratemapping',
            new pix_icon('i/settings', '')
        );
        $navigation->add_node($node);
    }

    if (has_capability('local/success_rate:view', $context)) {
        $url = new moodle_url('/local/success_rate/index.php', ['courseid' => $course->id]);
        $node = navigation_node::create(
            get_string('report', 'local_success_rate'),
            $url,
            navigation_node::TYPE_SETTING,
            null,
            'successratereport',
            new pix_icon('i/report', '')
        );
        $navigation->add_node($node);
    }
}

