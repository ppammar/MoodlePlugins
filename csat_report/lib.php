<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Extend course navigation with CSAT mapping link.
 */
function local_csat_report_extend_navigation_course($navigation, $course, $context) {
    if (has_capability('local/csat_report:manage', $context)) {
        $url = new moodle_url('/local/csat_report/mapping.php', ['id' => $course->id]);
        $navigation->add(
            get_string('mappingtitle', 'local_csat_report'),
            $url,
            navigation_node::TYPE_SETTING,
            null,
            'csat_mapping',
            new pix_icon('i/settings', '')
	);
		// --- NEW: Add CSAT & Survey Analysis Report menu.
		$urlreport = new moodle_url('/local/csat_report/view.php', ['id' => $course->id]);
		$navigation->add(
		    get_string('coursereporttitle', 'local_csat_report', $course->fullname),
		    $urlreport,
		    navigation_node::TYPE_SETTING,
		    null,
		    'local_csat_report_view',
		    new pix_icon('i/report', '')
		);	
    }
}

/**
 * Add site administration navigation under Reports (handled in settings.php).
 */
function local_csat_report_extend_navigation(global_navigation $root): void {
    // Intentionally empty; settings.php registers the page under Reports.
}
