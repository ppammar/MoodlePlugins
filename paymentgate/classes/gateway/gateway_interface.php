<?php
namespace local_paymentgate\gateway;

defined('MOODLE_INTERNAL') || die();

interface gateway_interface {
    public function get_name(): string;

    public function create_checkout(
        int $userid,
        float $amount,
        string $currency,
        string $paymentmethod,
        string $returnurl
    ): array;

    public function verify_status(string $checkoutid, string $paymentmethod): array;
}

