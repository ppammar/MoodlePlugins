<?php
// General.
$string['pluginname'] = 'Payment Gate';
$string['nav_paynow'] = 'Pay Now';
$string['settings_nelc_title'] = 'NELC Gateway Settings';
$string['cfg_amount'] = 'Site-wide payment amount';

// Global settings.
$string['cfg_amount'] = 'Site-wide payment amount';
$string['cfg_amount_desc'] = 'A one-time fee required before users can access or enrol in any course.';
$string['cfg_currency'] = 'Currency';
$string['cfg_currency_desc'] = 'ISO currency (e.g. SAR).';
$string['cfg_activegateway'] = 'Active gateway';
$string['cfg_activegateway_desc'] = 'Only the selected gateway is used at runtime.';
$string['cfg_showpaybanner'] = 'Show unpaid banner';
$string['cfg_showpaybanner_desc'] = 'Displays a reminder for unpaid users.';

// NELC settings.
$string['settings_nelc_title'] = 'NELC Gateway Settings';
$string['cfg_gatewayname'] = 'Gateway name';
$string['cfg_gatewayname_desc'] = 'Shown in logs/UI; helpful when multiple gateways exist.';
$string['cfg_environment'] = 'Environment';
$string['cfg_environment_desc'] = 'Sandbox for testing, Production for live.';
$string['env_sandbox'] = 'Sandbox';
$string['env_production'] = 'Production';
$string['cfg_clientid'] = 'Client ID';
$string['cfg_clientsecret'] = 'Client Secret';
$string['cfg_scope'] = 'Scope';
$string['cfg_scope_desc'] = 'OAuth2 scope (default: pay).';
$string['cfg_paymentmethod'] = 'Default payment method';
$string['cfg_paymentmethod_desc'] = 'Must match the brands you enable in the widget.';
$string['cfg_brands'] = 'Payment brands';
$string['cfg_brands_desc'] = 'Space-separated list (e.g., VISA MASTER MADA APPLEPAY).';

// UI.
$string['pay_title'] = 'Complete your payment';
$string['pay_amount'] = 'Amount';
$string['pay_summary'] = 'One-time payment required';
$string['pay_summary_desc'] = 'Click the button to open the secure payment page.';
$string['btn_paynow'] = 'Pay now';
$string['hpp_title'] = 'Secure payment page';
$string['hpp_note'] = 'You may be asked to complete additional authentication.';
$string['result_title'] = 'Payment status';
$string['result_code'] = 'Result code';

// Messages.
$string['msg_payment_required'] = 'Payment not completed. Please pay to proceed.';
$string['msg_already_paid'] = 'You have already completed your payment.';
$string['msg_payment_success'] = 'Thank you! Your payment was successful and access is now unlocked.';
$string['msg_payment_failed'] = 'Payment could not be verified or was declined.';
$string['error_user_not_paid'] = 'User has not paid.';
$string['error_checkout_create'] = 'Could not create checkout session.';
$string['error_oauth_token'] = 'Could not obtain OAuth token.';

// Privacy.
$string['privacy:metadata:table'] = 'The plugin stores payment attempts for audit and reconciliation.';
$string['privacy:metadata:timecreated'] = 'Timestamp of the payment attempt.';
$string['privacy:metadata:userid'] = 'User who attempted the payment.';
$string['privacy:metadata:courseid'] = 'Course ID associated with the payment (0 for site-wide).';
$string['privacy:metadata:gateway'] = 'Gateway identifier used.';
$string['privacy:metadata:status'] = 'Result status (success/failure/pending).';
$string['privacy:metadata:amount'] = 'Payment amount used.';
$string['privacy:metadata:currency'] = 'Payment currency used.';
$string['privacy:metadata:payment_method'] = 'Payment method selected for the checkout.';
$string['privacy:metadata:checkoutid'] = 'Checkout/session ID at the gateway.';
$string['privacy:metadata:orderid'] = 'Order ID/reference if available.';
$string['privacy:metadata:response_text'] = 'Full API response payload from the gateway.';
$string['privacy:metadata:userpref_paid'] = 'Indicates if the user has completed the site-wide payment.';
$string['globalsettings'] = 'Global settings';

$string['showbanner_profile'] = 'Show banner on Profile page';
$string['showbanner_profile_desc'] = 'When the user is unpaid, display a Pay now banner on /user/profile.php.';
$string['showbanner_mycourses'] = 'Show banner on My courses page';
$string['showbanner_mycourses_desc'] = 'When the user is unpaid, display a Pay now banner on /my/courses.php.';

$string['msg_payment_required_global'] = 'Payment not completed. Please pay to proceed.';
$string['paynow'] = 'Pay now'; // if not already present.

// Web hook
$string['webhook_heading'] = 'Webhook / Callback';
$string['webhook_enabled'] = 'Enable webhook processing';
$string['webhook_enabled_desc'] = 'If enabled, the plugin will accept server-to-server callbacks at the callback URL and verify payment status with the gateway.';
$string['orderprefix'] = 'Order/Transaction prefix';
$string['orderprefix_desc'] = 'Prefix used in merchant_transaction_id when creating checkouts (e.g., IHFX_).';
$string['webhook_token'] = 'Webhook token';
$string['webhook_token_desc'] = 'Bearer token required in Authorization header for callback requests. Keep this secret.';
$string['callback_url'] = 'Callback URL:';
$string['generate_token'] = 'Generate token';
$string['copy'] = 'Copy URL';
$string['copy_token'] = 'Copy token';
$string['copy_token_hint'] = 'Click "Copy token" after saving or generating; the field is masked for your security.';
$string['copied'] = 'Copied to clipboard.';
$string['token_not_visible'] = 'Token not visible. Save or generate a token first.';
$string['token_generated'] = 'A new webhook token has been generated.';
$string['enforce_manual_enrol_payment'] = 'Enforce payment for manually enrolled users';
$string['enforce_manual_enrol_payment_desc'] = 
    'If enabled, even users who are manually enrolled by teachers or admins must have a successful payment recorded (local_paymentgate_paid flag) before they can access courses. 
    If disabled, manually enrolled users can bypass the paywall restriction.';

