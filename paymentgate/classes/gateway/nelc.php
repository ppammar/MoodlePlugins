<?php
namespace local_paymentgate\gateway;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/filelib.php');

class nelc implements gateway_interface {
    protected string $env;
    protected string $apibase;
    protected string $widgetbase;
    protected string $clientid;
    protected string $clientsecret;
    protected string $scope;

    public function __construct() {
        $this->env = (string)(get_config('local_paymentgate', 'nelc_environment') ?? 'sandbox');
        if ($this->env === 'production') {
            $this->apibase = 'https://api.nelc.gov.sa';
            $this->widgetbase = 'https://eu-prod.oppwa.com';
        } else {
            $this->apibase = 'https://api-test.nelc.gov.sa';
            $this->widgetbase = 'https://eu-test.oppwa.com';
        }
        $this->clientid = (string)get_config('local_paymentgate', 'nelc_clientid');
        $this->clientsecret = (string)get_config('local_paymentgate', 'nelc_clientsecret');
        $this->scope = (string)(get_config('local_paymentgate', 'nelc_scope') ?? 'pay');
    }

    public function get_name(): string {
        return (string)(get_config('local_paymentgate', 'nelc_gatewayname') ?? 'NELC');
    }

    protected function get_oauth_token(): string {
        $cache = \cache::make('local_paymentgate', 'oauthtoken');
	//$key = 'nelc:' . $this->env;
	$key = 'nelc_' . $this->env; // simple-keys require [a-zA-Z0-9_]
        if ($tok = $cache->get($key)) {
            return $tok;
        }
        $url = $this->apibase . '/oauth2/v1/token';
        $auth = base64_encode($this->clientid . ':' . $this->clientsecret);
        $post = http_build_query([
            'grant_type' => 'client_credentials',
            'scope' => $this->scope,
        ]);
        $curl = new \curl();
        $curl->setHeader('Content-Type: application/x-www-form-urlencoded');
        $curl->setHeader('Authorization: Basic ' . $auth);
        $resp = $curl->post($url, $post);
        if ($curl->get_errno()) {
            throw new \moodle_exception('curlerror', 'error', '', $curl->error);
        }
        $data = json_decode($resp, true) ?? [];
        $token = (string)($data['access_token'] ?? '');
        if ($token === '') {
            throw new \moodle_exception('error_oauth_token', 'local_paymentgate', '', s($resp));
        }
        $ttl = max(300, ((int)($data['expires_in'] ?? 3600) - 60)); // safety margin.
        $cache->set($key, $token, $ttl);
        return $token;
    }
    /**/
    public function create_checkout(int $userid, float $amount, string $currency, string $paymentmethod, string $returnurl): array {
        $token = $this->get_oauth_token();
        $url = $this->apibase . '/payment-gateway/v1/checkout';
	$user = \core_user::get_user($userid, 'id,firstname,lastname');

	$prefix   = (string)(get_config('local_paymentgate', 'orderprefix') ?? 'IHFX_');
	$rand     = substr(strtoupper(bin2hex(random_bytes(3))), 0, 6);
	$stamp    = gmdate('Ymd\THis');
	$mtxid    = sprintf('%su%d-c%d-t%s-r%s', $prefix, $userid, (int)($GLOBALS['COURSE']->id ?? 0), $stamp, $rand);

        $payload = [
            'amount' => number_format($amount, 2, '.', ''),
            'currency' => $currency,
            'payment_method' => $paymentmethod,
            'customer_given_name' => (string)($user->firstname ?? ''),
            'customer_surname' => (string)($user->lastname ?? ''),
	    'customer_id' => (string)$userid,
	    'merchant_transaction_id'  => $mtxid,
        ];
        $curl = new \curl();
        $curl->setHeader('Content-Type: application/json');
        $curl->setHeader('Authorization: Bearer ' . $token);
        $resp = $curl->post($url, json_encode($payload));
        if ($curl->get_errno()) {
            throw new \moodle_exception('curlerror', 'error', '', $curl->error);
        }
        $data = json_decode($resp, true) ?? [];
        $id = $data['id'] ?? $data['checkout_id'] ?? null;
        $integrity = $data['integrity'] ?? null;
        if (empty($id) || empty($integrity)) {
            throw new \moodle_exception('error_checkout_create', 'local_paymentgate', '', s($resp));
        }
        return [
            'gateway' => 'nelc',
            'checkoutid' => $id,
            'integrity' => $integrity,
            'widgetsrc' => $this->widgetbase . '/v1/paymentWidgets.js?checkoutId=' . $id,
            'brands' => (string)(get_config('local_paymentgate', 'nelc_brands') ?? 'VISA MASTER MADA APPLEPAY'),
            'paymentmethod' => $paymentmethod,
            'raw' => $data,
        ];
    }
/*     */

public function create_checkout_1(int $userid, float $amount, string $currency, string $paymentmethod, string $returnurl): array {
    $token = $this->get_oauth_token(); // Throws if 401/403/etc.

    $api = ($this->env === 'production')
        ? 'https://api.nelc.gov.sa'
        : 'https://api-test.nelc.gov.sa';

    $url = $api . '/payment-gateway/v1/checkout';

    $payload = [
        'amount'              => sprintf('%.2f', $amount),
        'currency'            => $currency,
        'payment_method'      => $paymentmethod, // 'VISA/MasterCard' or 'MADA' or 'APPLEPAY'
        'customer_given_name' => fullname(\core_user::get_user($userid), true),
        'customer_surname'    => '',
        'customer_id'         => (string)$userid,
    ];

    $curl = new \curl();
    $curl->setHeader(['Content-Type: application/json', 'Authorization: Bearer ' . $token]);
    $resp = $curl->post($url, json_encode($payload));
    $info = $curl->get_info();
    $http = (int)($info['http_code'] ?? 0);

    if ($curl->get_errno() || $http >= 400) {
        // Surface precise diagnostics on screen + in DB.
        throw new \moodle_exception(
            'error_checkout_create',
            'local_paymentgate',
            '',
            "http=$http err={$curl->error} body=" . substr((string)$resp, 0, 2000)
        );
    }

    $data = json_decode($resp, true);
    if (empty($data['id'])) {
        throw new \moodle_exception(
            'error_checkout_create',
            'local_paymentgate',
            '',
            'Missing checkout id in response: ' . substr((string)$resp, 0, 2000)
        );
    }

    // Widget host.
    $widget = ($this->env === 'production') ? 'https://eu-prod.oppwa.com' : 'https://eu-test.oppwa.com';

    return [
        'checkoutid'    => $data['id'],
        'integrity'     => $data['integrity'] ?? '',
        'widgetsrc'     => $widget . '/v1/paymentWidgets.js?checkoutId=' . rawurlencode($data['id']),
        'brands'        => $this->brands,              // from settings (space-separated)
        'paymentmethod' => $paymentmethod,
        'raw'           => $data,
    ];
}    

    public function verify_status(string $checkoutid, string $paymentmethod): array {
        $token = $this->get_oauth_token();
        $url = $this->apibase . '/payment-gateway/v1/checkout/status?checkout_id=' . urlencode($checkoutid)
             . '&payment_method=' . urlencode($paymentmethod);
        $curl = new \curl();
        $curl->setHeader('Authorization: Bearer ' . $token);
        $resp = $curl->get($url);
        if ($curl->get_errno()) {
            throw new \moodle_exception('curlerror', 'error', '', $curl->error);
        }
        $data = json_decode($resp, true) ?? [];
        $code = (string)($data['result']['code'] ?? '');
        $amount = (float)($data['amount'] ?? 0);
        $currency = (string)($data['currency'] ?? '');
        $success = $this->is_success_code($code);
        return [
            'success' => $success,
            'code' => $code,
            'amount' => $amount,
            'currency' => $currency,
            'raw' => $data,
        ];
    }

    protected function is_success_code(string $code): bool {
        return $code !== '' && (str_starts_with($code, '000.') || str_starts_with($code, '00.'));
    }
}
