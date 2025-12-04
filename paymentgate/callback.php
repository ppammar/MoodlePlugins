<?php
// local/paymentgate/callback.php
// NELC webhook / callback endpoint.
// - Auth via `apikey: <token>` (also accepts Authorization: Bearer <token> for compatibility).
// - Prefers NDC for matching (payload['ndc']) to avoid duplicate rows.
// - Normalizes payment_method when webhook sends "CC" (uses payment_brand).
// - Update-only by default (no INSERT) to guarantee a single row per checkout.
// - Writes response_text (verification) + webhook_response (payload envelope), marks user paid.

define('NO_MOODLE_COOKIES', true);
require(__DIR__ . '/../../config.php');

@header('Content-Type: application/json; charset=utf-8');

// ---------- Hard guard: update-only (never insert a new row from webhook) ----------
const LPG_WEBHOOK_STRICT_UPDATE = true;

// ---------- Only POST ----------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'method_not_allowed']);
    exit;
}

// ---------- Feature gate ----------
$enabled = (int)get_config('local_paymentgate', 'webhook_enabled');
if (empty($enabled)) {
    http_response_code(403);
    echo json_encode(['error' => 'webhook_disabled']);
    exit;
}

// ---------- Auth: prefer `apikey: <token>`, accept `Authorization: Bearer <token>` ----------
$headers = function_exists('getallheaders') ? getallheaders() : [];
$provided = '';
if (is_array($headers)) {
    foreach ($headers as $k => $v) {
        $kl = strtolower((string)$k);
        if ($kl === 'apikey') {
            $provided = trim((string)$v);
            break;
        }
        if ($kl === 'authorization') { // backward compatible
            if (preg_match('/^\s*Bearer\s+(.+?)\s*$/i', (string)$v, $m)) {
                $provided = trim($m[1]);
                // Do not break; apikey header has priority if also present.
            }
        }
    }
} else {
    // Fallback if getallheaders() not available.
    if (!empty($_SERVER['HTTP_APIKEY'])) {
        $provided = trim((string)$_SERVER['HTTP_APIKEY']);
    } else if (!empty($_SERVER['HTTP_AUTHORIZATION']) &&
               preg_match('/^\s*Bearer\s+(.+?)\s*$/i', (string)$_SERVER['HTTP_AUTHORIZATION'], $m)) {
        $provided = trim($m[1]);
    }
}

$expected = (string)get_config('local_paymentgate', 'webhook_token');
if ($provided === '' || $expected === '' || !hash_equals($expected, $provided)) {
    http_response_code(401);
    echo json_encode(['error' => 'invalid_or_missing_apikey']);
    exit;
}

// (Optional) IP allowlist example:
// $allow = (string)get_config('local_paymentgate', 'webhook_ip_allowlist');
// if ($allow) { /* parse CSV and compare $_SERVER['REMOTE_ADDR'] */ }

// ---------- Parse JSON body ----------
$raw = file_get_contents('php://input') ?: '';
$payload = json_decode($raw, true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid_json']);
    exit;
}

// Extract identifiers.
$ndc           = (string)($payload['ndc'] ?? '');
$checkoutid    = (string)($payload['checkout_id'] ?? $payload['id'] ?? '');
$effectivecid  = $ndc !== '' ? $ndc : $checkoutid; // prefer NDC for matching & verification

// Payment method normalization.
$paymentmethod = (string)($payload['payment_method'] ?? '');
$brand         = (string)($payload['payment_brand'] ?? ($payload['card']['brand'] ?? ($payload['card']['scheme'] ?? ($payload['card']['type'] ?? ''))));

// If webhook uses generic "CC" or omits method, map by brand.
if ($paymentmethod === '' || strtoupper($paymentmethod) === 'CC') {
    $b = strtoupper($brand);
    if ($b === 'VISA' || $b === 'MASTER' || $b === 'MASTERCARD') {
        $paymentmethod = 'VISA/MASTERCARD';
    } else if ($b === 'MADA') {
        $paymentmethod = 'MADA';
    } else if ($b === 'APPLEPAY' || $b === 'APPLE_PAY' || $b === 'APPLE-PAY') {
        $paymentmethod = 'APPLEPAY';
    }
}
if ($paymentmethod === '') {
    $paymentmethod = (string)(get_config('local_paymentgate', 'nelc_paymentmethod') ?? 'VISA/MASTERCARD');
}

$mtxid     = (string)($payload['merchant_transaction_id'] ?? '');
$eventid   = (string)($payload['event_id'] ?? '');
$receivedat = time();

if ($effectivecid === '') {
    http_response_code(400);
    echo json_encode(['error' => 'missing_checkout_id']);
    exit;
}

global $DB;

// ---------- Locate existing tx row (prefer matching by effective checkout id / NDC) ----------
$tx = null;
$userid = 0;
$courseid = 0;

$recs = $DB->get_records_select('local_paymentgate_tx',
    'checkoutid = :cid',
    ['cid' => $effectivecid],
    'timecreated DESC', '*', 0, 1
);
if ($recs) {
    $tx = reset($recs);
    $userid = (int)$tx->userid;
    $courseid = (int)$tx->courseid;
    if (!empty($tx->payment_method)) {
        $paymentmethod = $tx->payment_method; // prefer what we logged during checkout creation
    }
}

// Fallback: try to parse IHFX_ merchant_transaction_id: IHFX_u{uid}-c{cid}-...
if (!$tx && $mtxid !== '') {
    if (preg_match('/^IHFX_.*?u(\d+)-c(\d+)-/i', $mtxid, $m2)) {
        $userid = (int)$m2[1];
        $courseid = (int)$m2[2];
    }
    if ($userid > 0) {
        $recs2 = $DB->get_records_select('local_paymentgate_tx',
            'userid = :uid AND courseid = :cid',
            ['uid' => $userid, 'cid' => $courseid],
            'timecreated DESC', '*', 0, 1
        );
        if ($recs2) {
            $tx = reset($recs2);
            if ($effectivecid === '' && !empty($tx->checkoutid)) {
                $effectivecid = $tx->checkoutid;
            }
            if (!empty($tx->payment_method)) {
                $paymentmethod = $tx->payment_method;
            }
        }
    }
}

// Optional extra fallback: shopper id in payload.
if (!$tx && empty($userid)) {
    $cust = $payload['custom_parameters']['shopper_customer_id'] ?? null;
    if (is_scalar($cust)) {
        $userid = (int)$cust;
    }
}

// ---------- Idempotent fast-path: already success ----------
if ($tx && isset($tx->status) && $tx->status === 'success') {
    if (empty($tx->webhook_response)) {
        $tx->webhook_response = json_encode([
            'source'       => 'webhook',
            'payload'      => $payload,
            'verification' => null,
            'eventid'      => $eventid,
            'receivedat'   => $receivedat,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $DB->update_record('local_paymentgate_tx', $tx);
    }
    echo json_encode(['status' => 'ok', 'duplicate' => true]);
    exit;
}

// ---------- Verify with gateway (authoritative) ----------
$amountcfg   = (float)(get_config('local_paymentgate', 'amount') ?? 0.0);
$currencycfg = (string)(get_config('local_paymentgate', 'currency') ?? 'SAR');

try {
    $result = \local_paymentgate\api::verify_status($effectivecid, $paymentmethod);

    $matchamount   = abs(((float)($result['amount'] ?? 0.0)) - $amountcfg) < 0.01;
    $matchcurrency = (strtoupper((string)($result['currency'] ?? '')) === strtoupper($currencycfg));
    $success = !empty($result['success']) && $matchamount && $matchcurrency;

    $webhookenvelope = json_encode([
        'source'       => 'webhook',
        'payload'      => $payload,
        'verification' => $result,
        'eventid'      => $eventid,
        'receivedat'   => $receivedat,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($tx) {
        // Only replace webhook_response if existing one is not already from a webhook.
        $replacewebhook = true;
        if (!empty($tx->webhook_response)) {
            $old = json_decode($tx->webhook_response, true);
            if (is_array($old) && ($old['source'] ?? '') === 'webhook') {
                $replacewebhook = false; // idempotent retry; keep first webhook body
            }
        }

        $tx->status = $success ? 'success' : 'failure';
        $tx->response_text = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($replacewebhook) {
            $tx->webhook_response = $webhookenvelope;
        }
        $DB->update_record('local_paymentgate_tx', $tx);

        $userid = (int)$tx->userid;

    } else {
        // No matching row found.
        if (LPG_WEBHOOK_STRICT_UPDATE) {
            http_response_code(202); // accepted; no state change
            echo json_encode(['status' => 'accepted_no_match']);
            exit;
        } else {
            // (Optional legacy behavior) create a new tx row when missing.
            \local_paymentgate\api::log_attempt(
                $userid ?: 0,
                $amountcfg,
                $currencycfg,
                $success ? 'success' : 'failure',
                $result,
                $effectivecid,
                $paymentmethod,
                $courseid ?: 0,
                $webhookenvelope
            );
        }
    }

    if ($success && $userid > 0) {
        \local_paymentgate\api::mark_user_paid($userid);
    }

    echo json_encode(['status' => 'ok', 'verified' => true, 'success' => (bool)$success]);
    exit;

} catch (Throwable $e) {
    $envelope = json_encode([
        'source'       => 'webhook',
        'payload'      => $payload,
        'verification' => ['exception' => $e->getMessage()],
        'eventid'      => $eventid,
        'receivedat'   => $receivedat,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($tx) {
        $tx->status = 'error';
        $tx->response_text = json_encode(['exception' => $e->getMessage()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $replacewebhook = true;
        if (!empty($tx->webhook_response)) {
            $old = json_decode($tx->webhook_response, true);
            if (is_array($old) && ($old['source'] ?? '') === 'webhook') {
                $replacewebhook = false;
            }
        }
        if ($replacewebhook) {
            $tx->webhook_response = $envelope;
        }
        $DB->update_record('local_paymentgate_tx', $tx);

    } else {
        if (LPG_WEBHOOK_STRICT_UPDATE) {
            http_response_code(202);
            echo json_encode(['status' => 'accepted_no_match', 'error' => 'no_tx']);
            exit;
        } else {
            \local_paymentgate\api::log_attempt(
                $userid ?: 0,
                $amountcfg,
                $currencycfg,
                'error',
                ['exception' => $e->getMessage()],
                $effectivecid,
                $paymentmethod,
                $courseid ?: 0,
                $envelope
            );
        }
    }

    http_response_code(500);
    echo json_encode(['error' => 'verification_failed', 'message' => $e->getMessage()]);
    exit;
}
