<?php
require(__DIR__ . '/../../config.php');
require_login();
require_capability('moodle/site:config', context_system::instance());
require_sesskey();

// Generate a strong, URL-safe token (~64 chars).
$tokenbytes = random_bytes(48);
$token = rtrim(strtr(base64_encode($tokenbytes), '+/', '-_'), '=');

// Save token to plugin config.
set_config('webhook_token', $token, 'local_paymentgate');

// Redirect back to the correct settings section with a success notice.
// IMPORTANT: match the page id used in settings.php (likely 'local_paymentgate').
$sectionid = 'local_paymentgate';

redirect(
    new moodle_url('/admin/settings.php', ['section' => $sectionid]),
    get_string('token_generated', 'local_paymentgate'),
    null,
    \core\output\notification::NOTIFY_SUCCESS
);
