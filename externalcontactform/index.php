<?php
require('../../config.php');
require_login();
$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/externalcontactform/index.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('pluginname', 'local_externalcontactform'));
$PAGE->set_heading(get_string('pluginname', 'local_externalcontactform'));

require_once(__DIR__ . '/classes/form/contact_form.php');

$mform = new \local_externalcontactform\form\contact_form();

// Prefill for logged-in users (editable).
$prefill = new stdClass();
if (isloggedin() && !isguestuser()) {
    $prefill->userfullname  = fullname($USER);
    $prefill->useremail     = $USER->email ?? '';
    $prefill->useriddisplay = $USER->profile['national_id'] ?? $USER->id;
    $prefill->userphone = $USER->profile['mobile_number'] ?? '';
}
$mform->set_data($prefill);

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/'));
} else if ($data = $mform->get_data()) {

    // Only enforce capability for authenticated users.
    if (isloggedin() && !isguestuser()) {
        require_capability('local/externalcontactform:submit', $context);
    }

    global $DB, $CFG;

    // Persist the submission.
    $record = (object)[
        'timecreated'     => time(),
        'userid'          => (isloggedin() && !isguestuser()) ? $USER->id : null,
        'ipaddress'       => getremoteaddr(),
        'useragent'       => $_SERVER['HTTP_USER_AGENT'] ?? null,
        'userfullname'    => trim($data->userfullname),
        'useremail'       => trim($data->useremail),
        'userphone'       => trim($data->userphone),
        'useriddisplay'   => trim($data->useriddisplay ?? ''),
        'beneficiarytype' => $data->beneficiarytype,
        'requesttype'     => $data->requesttype,
        'requesttitle'    => trim($data->requesttitle),
        'message'         => trim($data->message),
        'status'          => 'new',
        'hasfiles'        => 0,
    ];
    $record->id = $DB->insert_record('local_externalcontactform_subm', $record);

    // Save files ONLY for logged-in (guests don't see filemanager).
    $config = get_config('local_externalcontactform');
    $allowattachments = (isloggedin() && !isguestuser());
    $files = [];
    if ($allowattachments) {
        $draftitemid = file_get_submitted_draft_itemid('attachments');
        $fmopts = [
            'subdirs'        => 0,
            'maxfiles'       => (int)($config->maxfiles ?? 3),
            'maxbytes'       => (int)($config->maxbytes ?? 10485760),
            'accepted_types' => array_map('trim', explode(',', $config->acceptedtypes ?? '.pdf,.png,.jpg,.jpeg,.doc,.docx')),
        ];
        file_save_draft_area_files(
            $draftitemid,
            $context->id,
            'local_externalcontactform',
            'submissionfiles',
            $record->id,
            $fmopts
        );

        $fs = get_file_storage();
        $files = $fs->get_area_files(
            $context->id,
            'local_externalcontactform',
            'submissionfiles',
            $record->id,
            '',
            false
        );
        if (!empty($files)) {
            $record->hasfiles = 1;
            $DB->update_record('local_externalcontactform_subm', $record);
        }
    }

    // Build email.
    $supportemail = trim((string)($config->supportemail ?? ''));
    if (empty($supportemail) || !validate_email($supportemail)) {
        $supportemail = (!empty($CFG->supportemail) && validate_email($CFG->supportemail)) ? $CFG->supportemail : '';
    }
    // If still empty, as a last resort try noreply (not ideal to receive).
    if (empty($supportemail) || !validate_email($supportemail)) {
        $supportemail = (!empty($CFG->noreplyaddress) && validate_email($CFG->noreplyaddress)) ? $CFG->noreplyaddress : '';
    }

    $subject = $config->emailsubject ?? 'الدعم الفني – منصة التدريب الإلكتروني';

    $lines = [];
    $lines[] = get_string('email:header', 'local_externalcontactform');
    $lines[] = get_string('field:name', 'local_externalcontactform') . ': ' . $record->userfullname;
    $lines[] = get_string('field:email', 'local_externalcontactform') . ': ' . $record->useremail;
    $lines[] = get_string('field:mobile', 'local_externalcontactform') . ': ' . $record->userphone;
    $lines[] = get_string('field:id', 'local_externalcontactform') . ': ' . ($record->useriddisplay ?: '-');
    $lines[] = get_string('field:beneficiarytype', 'local_externalcontactform') . ': ' . $record->beneficiarytype;
    $lines[] = get_string('field:requesttype', 'local_externalcontactform') . ': ' . $record->requesttype;
    $lines[] = get_string('field:title', 'local_externalcontactform') . ': ' . $record->requesttitle;
    $lines[] = get_string('field:message', 'local_externalcontactform') . ":\n" . $record->message;

    if (!empty($files)) {
        $lines[] = get_string('email:attachments', 'local_externalcontactform');
        foreach ($files as $f) {
            $url = moodle_url::make_pluginfile_url(
                $f->get_contextid(),
                $f->get_component(),
                $f->get_filearea(),
                $f->get_itemid(),
                $f->get_filepath(),
                $f->get_filename(),
                true
            )->out(false);
            $lines[] = ' - ' . $f->get_filename() . ': ' . $url;
        }
    }

    $bodytext = implode("\n", $lines);
    $bodyhtml = nl2br(s($bodytext));

    $sent = false;
    if (!empty($supportemail) && validate_email($supportemail)) {
        // Moodle-native send.
        $touser = \core_user::get_support_user();   // Real user object with non-zero id.
        $touser->email = $supportemail;             // Deliver to configured mailbox.
        $fromuser = \core_user::get_noreply_user(); // SPF/DMARC-safe From.

        $sent = email_to_user(
            $touser,
            $fromuser,
            $subject,
            $bodytext,
            $bodyhtml,
            '', '', true,                                 // no attachment; html on
            $record->useremail, $record->userfullname     // Reply-To
        );

        if (!$sent) {
            // Fallback to PHP mail() if Moodle mailer fails (SMTP misconfig, etc.).
            $fromaddr = !empty($CFG->noreplyaddress)
                ? $CFG->noreplyaddress
                : ('noreply@' . (parse_url($CFG->wwwroot, PHP_URL_HOST) ?: 'localhost'));
            $subjectmime = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $headers = [
                "From: {$fromaddr}",
                "Reply-To: " . format_string($record->userfullname) . " <{$record->useremail}>",
                "MIME-Version: 1.0",
                "Content-Type: text/html; charset=UTF-8",
                "X-Mailer: Moodle ExternalContactForm",
            ];
            @mail($supportemail, $subjectmime, $bodyhtml, implode("\r\n", $headers), "-f{$fromaddr}");
        }
    } else {
        debugging('External contact form: No valid support email configured. Email not sent.', DEBUG_DEVELOPER);
    }

    redirect(new moodle_url('/local/externalcontactform/thanks.php'));
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('contactus', 'local_externalcontactform'));

// Prepare filemanager draft ONLY for logged-in non-guest users.
$config = get_config('local_externalcontactform');
$allowattachments = (isloggedin() && !isguestuser());
if ($allowattachments) {
    $draft = file_get_submitted_draft_itemid('attachments');
    file_prepare_draft_area(
        $draft,
        $PAGE->context->id,
        'local_externalcontactform',
        'submissionfiles',
        0,
        [
            'subdirs'        => 0,
            'maxfiles'       => (int)($config->maxfiles ?? 3),
            'maxbytes'       => (int)($config->maxbytes ?? 10485760),
            'accepted_types' => array_map('trim', explode(',', $config->acceptedtypes ?? '.pdf,.png,.jpg,.jpeg,.doc,.docx')),
        ]
    );
    $mform->set_data(['attachments' => $draft]);
}

$mform->display();
echo $OUTPUT->footer();

