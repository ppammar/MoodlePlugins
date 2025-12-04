<?php
namespace local_paymentgate\output;

defined('MOODLE_INTERNAL') || die();

use renderable, templatable, renderer_base;

class pay_page implements renderable, templatable {
    public function __construct(
        public float $amount,
        public string $currency
    ) {}

    public function export_for_template(renderer_base $output): array {
        return [
            'amount' => format_float($this->amount, 2),
            'currency' => s($this->currency),
        ];
    }
}
