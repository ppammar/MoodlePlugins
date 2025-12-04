<?php
require('../../config.php');
require_login();
require_capability('local/paymentgate:pay', context_system::instance());

$amount         = (float)get_config('local_paymentgate', 'amount');
$currency       = (string)(get_config('local_paymentgate', 'currency') ?? 'SAR');
$paymentmethod  = (string)(get_config('local_paymentgate', 'nelc_paymentmethod') ?? 'VISA/MasterCard');

// Pick up course context if coming from enrol page banner/link.
$courseid = optional_param('courseid', 0, PARAM_INT);

$PAGE->set_context(context_system::instance());
// IMPORTANT: keep courseid in the page URL so it persists across the form submit.
$PAGE->set_url(new moodle_url('/local/paymentgate/pay.php', ['courseid' => $courseid]));
$PAGE->set_title(get_string('pay_title', 'local_paymentgate'));
$PAGE->set_heading(get_string('pay_title', 'local_paymentgate'));

if (\local_paymentgate\api::user_is_paid($USER->id)) {
    redirect(new moodle_url('/'), get_string('msg_already_paid', 'local_paymentgate'), 3);
}

$mform = new \local_paymentgate\form\pay_form();

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/'));
} else if ($data = $mform->get_data()) {
    require_sesskey();

    // Create checkout via active gateway (NELC).
    $returnurl = (new moodle_url('/local/paymentgate/return.php'))->out(false);
    try {
        $checkout = \local_paymentgate\api::create_checkout($USER->id, $amount, $currency, $paymentmethod, $returnurl);

        // Log a PENDING attempt and include courseid (0 if not in a course context).
        \local_paymentgate\api::log_attempt(
            $USER->id,
            $amount,
            $currency,
            'pending',
            $checkout['raw'] ?? [],
            $checkout['checkoutid'] ?? '',
            $paymentmethod,
            $courseid
        );

        echo $OUTPUT->header();
        echo $OUTPUT->render_from_template('local_paymentgate/hpp', [
            'widgetsrc' => $checkout['widgetsrc'],
            'integrity' => $checkout['integrity'] ?? '',
            'brands'    => $checkout['brands'] ?? 'VISA MASTER',
            'returnurl' => $returnurl,
        ]);
        echo $OUTPUT->footer();
        exit;
    } catch (Throwable $e) {
        debugging('NELC checkout error: ' . $e->getMessage(), DEBUG_DEVELOPER);
        // Keep courseid in redirect so user returns to same context.
        redirect(
            new moodle_url('/local/paymentgate/pay.php', ['courseid' => $courseid]),
            get_string('error_checkout_create', 'local_paymentgate'),
            5,
            \core\output\notification::NOTIFY_ERROR
        );
    }
}

// Render pay page with form (courseid stays in $PAGE->url so it persists).
echo $OUTPUT->header();
$renderable = new \local_paymentgate\output\pay_page($amount, $currency);
$formhtml = $mform->render();
echo $OUTPUT->render_from_template('local_paymentgate/pay', [
    'amount' => format_float($amount, 2),
    'currency' => s($currency),
    'form' => $formhtml
]);
echo $OUTPUT->footer();
