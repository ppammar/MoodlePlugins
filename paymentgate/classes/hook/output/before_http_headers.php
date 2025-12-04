<?php
namespace local_paymentgate\hook\output;

defined('MOODLE_INTERNAL') || die();

class before_http_headers {
	public function __invoke(\core\hook\output\before_http_headers $hook): void {
        \local_paymentgate\api::require_paid_or_redirect();
    }
}
