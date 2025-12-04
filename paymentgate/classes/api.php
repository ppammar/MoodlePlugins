<?php
namespace local_paymentgate;

defined('MOODLE_INTERNAL') || die();

use context_system;
use moodle_url;

/**
 * Core API for local_paymentgate.
 *
 * - Gateway selection and calls (NELC in v1).
 * - "Paid" state management via user preference.
 * - Logging of payment attempts.
 * - Global paywall guard to enforce payment before access/enrolment.
 */
class api {

    /**
     * Returns the active gateway id (e.g. 'nelc').
     */
    public static function active_gateway_id(): string {
        return (string)(get_config('local_paymentgate', 'activegateway') ?? 'nelc');
    }

    /**
     * Factory: return an instance of the active gateway implementation.
     *
     * @return \local_paymentgate\gateway\gateway_interface
     */
    public static function get_gateway(): \local_paymentgate\gateway\gateway_interface {
        $active = self::active_gateway_id();
        switch ($active) {
            case 'nelc':
            default:
                return new \local_paymentgate\gateway\nelc();
        }
    }

    /**
     * Check if a user has completed the site-wide payment.
     */
    public static function user_is_paid(int $userid): bool {
        $paid = (int)get_user_preferences('local_paymentgate_paid', 0, $userid);
        return $paid > 0;
    }

    /**
     * Mark a user as paid (stores timestamp).
     */
    public static function mark_user_paid(int $userid): void {
        set_user_preference('local_paymentgate_paid', time(), $userid);
    }

    /**
     * Create a checkout via the active gateway.
     *
     * @param int $userid
     * @param float $amount
     * @param string $currency
     * @param string $paymentmethod e.g. 'VISA/MasterCard', 'MADA', 'APPLEPAY'
     * @param string $returnurl absolute URL to return.php
     * @return array gateway-normalised payload (checkoutid, integrity, widgetsrc, brands, paymentmethod, raw...)
     */
    public static function create_checkout(int $userid, float $amount, string $currency, string $paymentmethod, string $returnurl): array {
        $gw = self::get_gateway();
        return $gw->create_checkout($userid, $amount, $currency, $paymentmethod, $returnurl);
    }

    /**
     * Verify payment status server-to-server.
     *
     * @param string $checkoutid
     * @param string $paymentmethod
     * @return array ['success'=>bool,'code'=>string,'amount'=>float,'currency'=>string,'raw'=>array]
     */
    public static function verify_status(string $checkoutid, string $paymentmethod): array {
        $gw = self::get_gateway();
        return $gw->verify_status($checkoutid, $paymentmethod);
    }

    /**
     * Log a payment attempt.
     *
     * @param int $userid
     * @param float $amount
     * @param string $currency
     * @param string $status 'pending'|'success'|'failure'
     * @param array $payload raw gateway payload to be JSON-encoded
     * @param string $checkoutid
     * @param string $paymentmethod
     * @param int $courseid default 0 for site-wide
     * @return int inserted record id
     */
    public static function log_attempt(
        int $userid,
        float $amount,
        string $currency,
        string $status,
        array $payload,
        string $checkoutid = '',
        string $paymentmethod = '',
        int $courseid = 0,
        string $webhookresponse = ''
    ): int {
        global $DB;

        $rec = (object)[
            'timecreated'   => time(),
            'userid'        => $userid,
            'courseid'      => $courseid,
            'gateway'       => self::active_gateway_id(),
            'status'        => $status,
            'amount'        => $amount,
            'currency'      => $currency,
            'payment_method'=> $paymentmethod ?: null,
            'checkoutid'    => $checkoutid ?: null,
            'orderid'       => $payload['orderid'] ?? null,
	    'response_text' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
	    'webhook_response' => $webhookresponse,
        ];

        return $DB->insert_record('local_paymentgate_tx', $rec);
    }

    /**
     * Global guard: enforce payment before course access/enrolment.
     *
     * This is intended to be called from output hooks, e.g.:
     * - \local_paymentgate\hook\output\before_http_headers
     * - (optionally) \local_paymentgate\hook\output\before_standard_html_head
     *
     * Redirects unpaid users to /local/paymentgate/pay.php, and blocks manual
     * enrol AJAX with a clear error.
     */
    public static function require_paid_or_redirect(): void {
        global $CFG, $USER;

        // Skip CLI or during upgrades/installation.
        if (defined('CLI_SCRIPT') && CLI_SCRIPT) {
            return;
        }
        if (!empty($CFG->upgraderunning)) {
            return;
        }
	$enforce_manual = get_config('local_paymentgate', 'enforce_manual_enrol_payment');

        // Skip admin pages to avoid blocking configuration/upgrade screens.
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        if (str_starts_with($script, '/admin/')) {
            return;
        }

        // Only enforce for logged-in, non-guest users.
        if (!isloggedin() || isguestuser()) {
            return;
        }

        // Allow staff with bypass capability.
        $sysctx = context_system::instance();
        if (has_capability('local/paymentgate:bypass', $sysctx)) {
            return;
        }

        // Allow already-paid users.
        if (self::user_is_paid($USER->id)) {
            return;
        }

        // Allow our own pages and login.
        $allowedscripts = [
            '/local/paymentgate/pay.php',
            '/local/paymentgate/return.php',
            '/login/index.php',
        ];
        foreach ($allowedscripts as $s) {
            // Use ends-with so it still matches if Moodle is deployed under a subdir.
            if (str_ends_with($script, $s)) {
                return;
            }
        }

        // Block manual enrol AJAX cleanly with an error.
        if (str_contains($script, '/enrol/manual/ajax.php')) {
            throw new \moodle_exception('error_user_not_paid', 'local_paymentgate');
        }
// Skip enforcement if user is manually enrolled and setting disabled.
if (empty($enforce_manual)) {
    global $COURSE, $USER, $DB;
    if (!empty($COURSE->id)) {
        $sql = "SELECT e.enrol
                  FROM {user_enrolments} ue
                  JOIN {enrol} e ON e.id = ue.enrolid
                 WHERE ue.userid = :uid AND e.courseid = :cid";
        $params = ['uid' => $USER->id, 'cid' => $COURSE->id];
        $enrols = $DB->get_records_sql($sql, $params);
        foreach ($enrols as $en) {
            if ($en->enrol === 'manual') {
                // User has manual enrolment and enforcement is off.
                return;
            }
        }
    }
}
        // Redirect all other pages (including enrol/index.php, course/view.php, etc.).
        $redirect = new moodle_url('/local/paymentgate/pay.php', ['reason' => 'required']);
        redirect(
            $redirect,
            get_string('msg_payment_required', 'local_paymentgate'),
            0,
            \core\output\notification::NOTIFY_WARNING
        );
    }
}
