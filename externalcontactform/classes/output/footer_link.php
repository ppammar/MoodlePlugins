<?php
namespace local_externalcontactform\output;

use renderable;
use templatable;
use renderer_base;
use moodle_url;

class footer_link implements renderable, templatable {
    public function export_for_template(renderer_base $output): array {
        $config = get_config('local_externalcontactform');
        $label = $config->linktext ?: get_string('contactus', 'local_externalcontactform');
        $url = $config->formurl ?: (new moodle_url('/local/externalcontactform/index.php'))->out(false);
        return [
            'url' => $url,
            'label' => $label
        ];
    }
}
