<?php
require('../../config.php');
require_login();

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/paymentgate/return.php'));
$PAGE->set_title(get_string('result_title', 'local_paymentgate'));
$PAGE->set_heading(get_string('result_title', 'local_paymentgate'));

// Widget posts back with checkout ID ('id' or 'checkout_id').
$checkoutid = optional_param('id', '', PARAM_RAW_TRIMMED);
if ($checkoutid === '') {
    $checkoutid = required_param('checkout_id', PARAM_RAW_TRIMMED);
}

$paymentmethod = (string)(get_config('local_paymentgate', 'nelc_paymentmethod') ?? 'VISA/MASTERCARD');
$amountcfg   = (float)get_config('local_paymentgate', 'amount');
$currencycfg = (string)(get_config('local_paymentgate', 'currency') ?? 'SAR');

try {
    // Verify via API (authoritative).
    $result = \local_paymentgate\api::verify_status($checkoutid, $paymentmethod);

    $matchamount   = abs(((float)$result['amount']) - $amountcfg) < 0.01;
    $matchcurrency = (strtoupper((string)$result['currency']) === strtoupper($currencycfg));
    $success = !empty($result['success']) && $matchamount && $matchcurrency;

    global $DB, $USER;
    // Find our most recent record for this checkoutid+userid.
    $tx = $DB->get_records_select('local_paymentgate_tx',
        'checkoutid = :cid AND userid = :uid',
        ['cid' => $checkoutid, 'uid' => $USER->id],
        'timecreated DESC', '*', 0, 1
    );
    $tx = $tx ? reset($tx) : null;
    $courseid = $tx ? (int)$tx->courseid : 0;

    // Synthetic "return" envelope (only used if no webhook has been saved yet).
    $synthetic = json_encode([
        'source'       => 'return',
        'verification' => $result,
        'receivedat'   => time(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($tx) {
        $tx->status = $success ? 'success' : 'failure';
        $tx->response_text = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Only set webhook_response if it's empty OR if it is a previous synthetic 'return'.
        $setreturn = true;
        if (!empty($tx->webhook_response)) {
            $old = json_decode($tx->webhook_response, true);
            if (is_array($old) && ($old['source'] ?? '') === 'webhook') {
                $setreturn = false; // already have a real webhook; keep it.
            }
        }
        if ($setreturn) {
            $tx->webhook_response = $synthetic;
        }

        $DB->update_record('local_paymentgate_tx', $tx);
    } else {
        // Create a record if none exists.
        \local_paymentgate\api::log_attempt(
            $USER->id, $amountcfg, $currencycfg, $success ? 'success' : 'failure',
            $result, $checkoutid, $paymentmethod, $courseid, $synthetic
        );
    }

    if ($success) {
        \local_paymentgate\api::mark_user_paid($USER->id);
        $message = get_string('msg_payment_success', 'local_paymentgate');
    } else {
        $message = get_string('msg_payment_failed', 'local_paymentgate');
    }

    echo $OUTPUT->header();
    echo $OUTPUT->render_from_template('local_paymentgate/result', [
        'success' => $success,
        'message' => $message,
        'code'    => s($result['code'] ?? '')
    ]);

    // Continue target: course enrol if known; otherwise My courses.
    if ($success) {
        $continue = $courseid > 0
            ? new moodle_url('/enrol/index.php', ['id' => $courseid])
            : new moodle_url('/my/courses.php');
    } else {
        $continue = new moodle_url('/local/paymentgate/pay.php', ['courseid' => $courseid]);
    }

    echo $OUTPUT->continue_button($continue);
    echo $OUTPUT->footer();

} catch (Throwable $e) {
    global $DB, $USER;
    $courseid = 0;
    $tx = $DB->get_records_select('local_paymentgate_tx',
        'checkoutid = :cid AND userid = :uid',
        ['cid' => $checkoutid, 'uid' => $USER->id],
        'timecreated DESC', '*', 0, 1
    );
    $tx = $tx ? reset($tx) : null;
    if ($tx) { $courseid = (int)$tx->courseid; }

    // Log error; attach synthetic envelope.
    $synthetic = json_encode([
        'source'       => 'return',
        'verification' => ['exception' => $e->getMessage()],
        'receivedat'   => time(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($tx) {
        $tx->status = 'error';
        $tx->response_text = json_encode(['exception' => $e->getMessage()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $setreturn = true;
        if (!empty($tx->webhook_response)) {
            $old = json_decode($tx->webhook_response, true);
            if (is_array($old) && ($old['source'] ?? '') === 'webhook') {
                $setreturn = false;
            }
        }
        if ($setreturn) {
            $tx->webhook_response = $synthetic;
        }

        $DB->update_record('local_paymentgate_tx', $tx);
    } else {
        \local_paymentgate\api::log_attempt(
            $USER->id, $amountcfg, $currencycfg, 'error',
            ['exception' => $e->getMessage()], $checkoutid, $paymentmethod, $courseid, $synthetic
        );
    }

    echo $OUTPUT->header();
    echo $OUTPUT->render_from_template('local_paymentgate/result', [
        'success' => false,
        'message' => get_string('msg_payment_failed', 'local_paymentgate') . ' ' . s($e->getMessage())
    ]);
    echo $OUTPUT->continue_button(new moodle_url('/local/paymentgate/pay.php', ['courseid' => $courseid]));
    echo $OUTPUT->footer();
}
