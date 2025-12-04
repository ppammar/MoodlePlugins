<?php
namespace local_paymentgate\hook\output;

defined('MOODLE_INTERNAL') || die();

/** Fires just before HTML footer output. */
class before_footer {
    public function __invoke(\core\hook\output\before_footer $hook): void {
        \local_paymentgate\api::require_paid_or_redirect();
    }
}

