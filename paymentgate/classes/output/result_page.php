<?php
namespace local_paymentgate\output;

defined('MOODLE_INTERNAL') || die();

use renderable, templatable, renderer_base;

class result_page implements renderable, templatable {
    public function __construct(
        public bool $success,
        public string $message,
        public ?string $code = null
    ) {}

    public function export_for_template(renderer_base $output): array {
        return [
            'success' => $this->success,
            'message' => format_text($this->message, FORMAT_PLAIN),
            'code'    => s((string)$this->code),
        ];
    }
}
