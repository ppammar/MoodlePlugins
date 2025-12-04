<?php
namespace local_paymentgate\hook\output;

defined('MOODLE_INTERNAL') || die();

class before_standard_html_head {
    public function __invoke(\core\hook\output\before_standard_html_head $hook): void {
        // Enforce global redirect when possible.
        \local_paymentgate\api::require_paid_or_redirect();

        // UX: if on enrol/index.php and unpaid, hide button & show Pay Now.
        global $PAGE, $USER;
        if (!isloggedin() || isguestuser()) {
            return;
        }
        if (\local_paymentgate\api::user_is_paid($USER->id)) {
            return;
        }
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        if (!str_ends_with($script, '/enrol/index.php')) {
            return;
        }
        // Inject AMD to manipulate the page safely.
        $PAGE->requires->js_call_amd('local_paymentgate/hideenrol', 'init', [
            'payurl' => (new \moodle_url('/local/paymentgate/pay.php'))->out(false),
            'message' => get_string('msg_payment_required', 'local_paymentgate'),
        ]);
    }
}

