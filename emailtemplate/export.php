<?php
require(__DIR__.'/../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/emailtemplate:view', $context);

$filename = 'emailtemplates-' . date('Ymd-His') . '.json';

$recs = $DB->get_records('local_emailtmpl', null, 'id ASC');
$data = [];
foreach ($recs as $r) {
    $langs = $DB->get_records('local_emailtmpl_lang', ['templateid' => $r->id], 'lang ASC');
    $data[] = [
        'template' => $r,
        'langs' => array_values($langs),
    ];
}

$json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="'.$filename.'"');
echo $json;
exit;
