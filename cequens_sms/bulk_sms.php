<?php
require('../../config.php');
require_once($CFG->dirroot.'/local/cequens_sms/classes/form/bulk_sms_form.php');
require_once($CFG->dirroot.'/local/cequens_sms/classes/helper.php');

require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/cequens_sms/bulk_sms.php'));
$PAGE->set_title(get_string('bulksms', 'local_cequens_sms'));
$PAGE->set_heading(get_string('bulksms', 'local_cequens_sms'));

$mform = new \local_cequens_sms\form\bulk_sms_form();

$results = null;
if ($mform->is_cancelled()) {
    redirect(new moodle_url('/admin/search.php#linkserver'));
} else if ($data = $mform->get_data()) {
    // Get file content from filepicker
    $content = $mform->get_file_content('csvfile');
    $lines = preg_split('/\r\n|\r|\n/', trim($content));
    $valid = [];
    $invalid = [];

    foreach ($lines as $line) {
        $raw = trim($line);
        if ($raw === '') { continue; }

        // Only digits allowed
        if (!preg_match('/^\d+$/', $raw)) {
            $invalid[] = $raw;
            continue;
        }

        // Convert 05XXXXXXXX -> 9665XXXXXXXX
        if (preg_match('/^05\d{8}$/', $raw)) {
            $raw = '966' . substr($raw, 1);
        }

        // Accept E.164-like digits without plus, 10-15 digits
        if (preg_match('/^\d{10,15}$/', $raw)) {
            $valid[$raw] = true; // de-dup using keys
        } else {
            $invalid[] = $raw;
        }
    }

    $valid = array_keys($valid);
    $sent = 0;
    $failed = 0;

    foreach ($valid as $msisdn) {
        $ok = \local_cequens_sms\helper::send_sms_to_msisdn($msisdn, $data->message);
        if ($ok) { $sent++; } else { $failed++; }
    }

    $results = (object)[
        'total' => count($lines),
        'valid' => count($valid),
        'invalid' => count($invalid),
        'sent' => $sent,
        'failed' => $failed,
        'invalidsamples' => array_slice($invalid, 0, 10),
    ];
}

echo $OUTPUT->header();

echo $OUTPUT->heading(get_string('bulksms', 'local_cequens_sms'), 3);

if ($results) {
    echo html_writer::start_div('alert alert-info');
    echo html_writer::div(get_string('linesprocessed', 'local_cequens_sms', $results->total));
    echo html_writer::div(get_string('numbersparsed', 'local_cequens_sms', $results->valid));
    echo html_writer::div(get_string('numberssent', 'local_cequens_sms', $results->sent));
    if ($results->invalid > 0) {
        echo html_writer::div(get_string('invalidnumbers', 'local_cequens_sms', $results->invalid));
        echo html_writer::alist($results->invalidsamples);
    }
    echo html_writer::end_div();
}

$mform->display();

echo $OUTPUT->footer();
