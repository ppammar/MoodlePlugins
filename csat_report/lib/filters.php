<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Returns info about the 'department' custom course field.
 *
 * @return array{id:int,type:string,options:array}
 */
function local_csat_report_department_fieldinfo(): array {
    global $DB;
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $sql = "
        SELECT f.id, f.type, f.configdata
          FROM {customfield_field} f
          JOIN {customfield_category} cat ON cat.id = f.categoryid
         WHERE f.shortname = :shortname
           AND cat.component = :component
           AND cat.area = :area
         LIMIT 1
    ";
    $params = [
        'shortname' => 'department',
        'component' => 'core_course',
        'area'      => 'course',
    ];
    $rec = $DB->get_record_sql($sql, $params);

    if (!$rec) {
        return $cache = ['id' => 0, 'type' => '', 'options' => []];
    }

    $options = [];
    if ($rec->type === 'select' && !empty($rec->configdata)) {
        $cfg = json_decode($rec->configdata, true);
        if (!empty($cfg['options'])) {
            $lines = preg_split('/\R/u', (string)$cfg['options']);
            $i = 1;
            foreach ($lines as $line) {
                $label = trim($line);
                if ($label !== '') {
                    $options[(string)$i] = $label;
                }
                $i++;
            }
        }
    }

    return $cache = ['id'=>(int)$rec->id,'type'=>(string)$rec->type,'options'=>$options];
}

/**
 * Build dropdown options for Department filter.
 *
 * @return array key => label
 */
function local_csat_report_department_options(): array {
    global $DB;
    $info = local_csat_report_department_fieldinfo();

    $opts = ['' => get_string('alldepartments', 'local_csat_report')];
    if (!$info['id']) {
        return $opts;
    }

    if ($info['type'] === 'select' && !empty($info['options'])) {
        return $opts + $info['options'];
    }

    // For text fields → query distinct values.
    $values = $DB->get_fieldset_sql("
        SELECT DISTINCT TRIM(COALESCE(cfd.value, cfd.charvalue, cfd.shortcharvalue)) AS v
          FROM {customfield_data} cfd
         WHERE cfd.fieldid = :fid
           AND COALESCE(cfd.value, cfd.charvalue, cfd.shortcharvalue) IS NOT NULL
           AND TRIM(COALESCE(cfd.value, cfd.charvalue, cfd.shortcharvalue)) <> ''
         ORDER BY v ASC
    ", ['fid'=>$info['id']]);

    foreach ($values as $v) {
        $opts[$v] = $v;
    }

    return $opts;
}

