<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Get info about the 'department' custom field on courses.
 *
 * @return array ['id'=>int, 'type'=>string, 'options'=>array]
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
        $cache = ['id' => 0, 'type' => '', 'options' => []];
        return $cache;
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
                    $options[(string)$i] = $label; // select fields store index in intvalue
                }
                $i++;
            }
        }
    }

    $cache = ['id' => (int)$rec->id, 'type' => (string)$rec->type, 'options' => $options];
    return $cache;
}

/**
 * Build department dropdown options for filter form.
 *
 * @return array ['' => 'All departments', ...]
 */
function local_csat_report_department_options(): array {
    global $DB;
    $info = local_csat_report_department_fieldinfo();

    $opts = ['' => get_string('alldepartments', 'local_csat_report')];
    if (!$info['id']) {
        return $opts;
    }

    if ($info['type'] === 'select' && !empty($info['options'])) {
        foreach ($info['options'] as $idx => $label) {
            $opts[(string)$idx] = $label;
        }
        return $opts;
    }

    // Text-based field → fetch distinct values.
    $values = $DB->get_fieldset_sql("
        SELECT DISTINCT TRIM(COALESCE(cfd.value, cfd.charvalue, cfd.shortcharvalue)) AS v
          FROM {customfield_data} cfd
         WHERE cfd.fieldid = :fid
           AND COALESCE(cfd.value, cfd.charvalue, cfd.shortcharvalue) IS NOT NULL
           AND TRIM(COALESCE(cfd.value, cfd.charvalue, cfd.shortcharvalue)) <> ''
         ORDER BY v ASC
    ", ['fid' => $info['id']]);
    foreach ($values as $v) {
        $opts[$v] = $v;
    }

    return $opts;
}

/**
 * Build trainer dropdown options (only users who are teacher/editingteacher in CSAT-mapped courses).
 *
 * @return array userid => fullname
 */
function local_csat_report_trainer_options(): array {
    global $DB;
    static $cache = null;

    if ($cache !== null) {
        return $cache;
    }

    $sql = "
        SELECT DISTINCT u.id,
                        u.firstname, u.lastname,
                        u.firstnamephonetic, u.lastnamephonetic,
                        u.middlename, u.alternatename
          FROM {user} u
          JOIN {role_assignments} ra ON ra.userid = u.id
          JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = :ctxcourse
          JOIN {role} r ON r.id = ra.roleid
          JOIN {course} c ON c.id = ctx.instanceid
          JOIN {local_csat_dimmap} m ON m.courseid = c.id
         WHERE r.shortname IN ('teacher','editingteacher')
           AND u.deleted = 0
      ORDER BY u.lastname, u.firstname
    ";

    $users = $DB->get_records_sql($sql, ['ctxcourse' => CONTEXT_COURSE]);

    $opts = ['' => get_string('alltrainers', 'local_csat_report')];
    foreach ($users as $u) {
        $opts[$u->id] = fullname($u);
    }

    $cache = $opts;
    return $opts;
}

/**
 * Compute filtered course IDs based on category, name, shortname, department, start date, and trainer.
 *
 * @param int $categoryid
 * @param string $q
 * @param string $department
 * @param int $datefrom
 * @param int $dateto
 * @param int $trainerid
 * @param string $shortname  Optional exact shortname filter.
 * @return int[]
 */
function local_csat_report_filtered_courseids(
    int $categoryid,
    string $q,
    string $department,
    int $datefrom = 0,
    int $dateto = 0,
    int $trainerid = 0,
    string $shortname = ''
): array {
    global $DB;

    $where  = ['c.id <> 1']; // exclude site course
    $params = [];
    $joins  = [];

    // Category filter.
    if ($categoryid > 0) {
        $cat = \core_course_category::get($categoryid, IGNORE_MISSING);
        if (!$cat) {
            return [];
        }
        $catids = $cat->get_all_children_ids();
        $catids[] = $categoryid;
        [$catsql, $catparams] = $DB->get_in_or_equal($catids, SQL_PARAMS_NAMED, 'cat');
        $where[] = "c.category $catsql";
        $params += $catparams;
    }

    // Course fullname LIKE filter.
    $qnorm = trim(preg_replace('/\s+/u', ' ', (string)$q));
    if ($qnorm !== '') {
        $likesql = $DB->sql_like('c.fullname', ':q', false, false);
        $where[] = $likesql;
        $params['q'] = '%' . $DB->sql_like_escape($qnorm) . '%';
    }

    // NEW: Exact Course shortname filter.
    $shortname = trim($shortname);
    if ($shortname !== '') {
        $where[] = 'c.shortname = :shortname';
        $params['shortname'] = $shortname;
    }

    // Department filter.
    $dept = trim((string)$department);
    if ($dept !== '') {
        $info = local_csat_report_department_fieldinfo();
        if (!$info['id']) {
            return [];
        }
        $joins[] = "JOIN {customfield_data} cfd ON (cfd.instanceid = c.id AND cfd.fieldid = :deptfieldid)";
        $params['deptfieldid'] = $info['id'];

        if ($info['type'] === 'select') {
            if (!array_key_exists($dept, $info['options'])) {
                return []; // invalid option
            }
            $where[] = "cfd.intvalue = :deptindex";
            $params['deptindex'] = (int)$dept;
        } else {
            $where[] = "TRIM(COALESCE(cfd.value, cfd.charvalue, cfd.shortcharvalue)) = :deptvalue";
            $params['deptvalue'] = $dept;
        }
    }

    // Date filters: course startdate.
    if ($datefrom > 0 && $dateto > 0) {
        $where[] = "c.startdate BETWEEN :datefrom AND :dateto";
        $params['datefrom'] = $datefrom;
        $params['dateto']   = $dateto;
    } else if ($datefrom > 0) {
        $startofday = strtotime('midnight', $datefrom);
        $endofday   = $startofday + 86399;
        $where[] = "c.startdate BETWEEN :datefrom AND :dateto";
        $params['datefrom'] = $startofday;
        $params['dateto']   = $endofday;
    } else if ($dateto > 0) {
        $startofday = strtotime('midnight', $dateto);
        $endofday   = $startofday + 86399;
        $where[] = "c.startdate BETWEEN :datefrom AND :dateto";
        $params['datefrom'] = $startofday;
        $params['dateto']   = $endofday;
    }

    // Trainer filter.
    if ($trainerid > 0) {
        $joins[] = "JOIN {context} ctx ON ctx.instanceid = c.id AND ctx.contextlevel = :ctxcourse";
        $joins[] = "JOIN {role_assignments} ra ON ra.contextid = ctx.id AND ra.userid = :trainerid";
        $joins[] = "JOIN {role} r ON r.id = ra.roleid";
        $where[] = "r.shortname IN ('teacher','editingteacher')";
        $params['ctxcourse'] = CONTEXT_COURSE;
        $params['trainerid'] = $trainerid;
    }

    $joinsql  = empty($joins) ? '' : ' ' . implode(' ', $joins);
    $wheresql = implode(' AND ', $where);

    $sql = "SELECT DISTINCT c.id
              FROM {course} c
              $joinsql
             WHERE $wheresql
          ORDER BY c.sortorder ASC";

    $ids = $DB->get_fieldset_sql($sql, $params);
    return array_map('intval', $ids);
}


/**
 * Compute satisfaction breakdown for a given dimension (site-level).
 *
 * @param string $item One of: general | trainer | content | platform
 * @param array $courseids
 * @return array
 */
function local_csat_report_satisfactionbreakdown(string $item, array $courseids = []): array {
    global $DB;

    if (empty($courseids)) {
        return ['scored' => 0, 'totalpoints' => 0, 'submissions' => 0, 'rate' => 0];
    }

    // --- General satisfaction (aggregate of all mapped dimensions).
    if ($item === 'general') {
        [$insql, $inparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'cg');
        $maps = $DB->get_records_select('local_csat_dimmap', "courseid $insql", $inparams);
        if (empty($maps)) {
            return ['scored' => 0, 'totalpoints' => 0, 'submissions' => 0, 'rate' => 0];
        }

        $mapindex = [];
        foreach ($maps as $m) {
            $mapindex[$m->courseid . '-' . $m->source . '-' . $m->questionid] = true;
        }

        $submissionset = [];
        $scored = 0;

        // Feedback.
        $sql = "
            SELECT fv.id, fc.userid, f.course AS courseid, fi.id AS qid, CAST(fv.value AS SIGNED) AS rating
              FROM {feedback} f
              JOIN {feedback_item} fi ON fi.feedback = f.id AND fi.typ = 'multichoicerated'
              JOIN {feedback_completed} fc ON fc.feedback = f.id
              JOIN {feedback_value} fv ON fv.completed = fc.id AND fv.item = fi.id
             WHERE f.course $insql
        ";
        $frows = $DB->get_records_sql($sql, $inparams);
        foreach ($frows as $r) {
            $key = $r->courseid . '-feedback-' . $r->qid;
            if (isset($mapindex[$key])) {
                $uc = $r->userid . '-' . $r->courseid;
                $submissionset[$uc] = true;
                if ((int)$r->rating >= 4) {
                    $scored++;
                }
            }
        }

        // Questionnaire.
        if ($DB->get_manager()->table_exists('questionnaire')) {
            $sql = "
                SELECT qrr.id, qr.userid, cm.course AS courseid, qq.id AS qid, CAST(qrr.rankvalue AS SIGNED) AS rating
                  FROM {questionnaire} qn
                  JOIN {course_modules} cm ON cm.instance = qn.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = 'questionnaire'
                  JOIN {questionnaire_survey} qs ON qs.id = qn.sid
                  JOIN {questionnaire_question} qq ON qq.surveyid = qs.id
                  JOIN {questionnaire_response} qr ON qr.survey_id = qs.id
                  JOIN {questionnaire_response_rank} qrr ON qrr.response_id = qr.id AND qrr.question_id = qq.id
                 WHERE cm.course $insql
            ";
            $qrows = $DB->get_records_sql($sql, $inparams);
            foreach ($qrows as $r) {
                $key = $r->courseid . '-questionnaire-' . $r->qid;
                if (isset($mapindex[$key])) {
                    $uc = $r->userid . '-' . $r->courseid;
                    $submissionset[$uc] = true;
                    if ((int)$r->rating >= 4) {
                        $scored++;
                    }
                }
            }
        }

        $submissions = count($submissionset);
        $totalpoints = $submissions * 10;
        $rate = $totalpoints > 0 ? round(($scored / $totalpoints) * 100, 2) : 0;

        return compact('scored', 'totalpoints', 'submissions', 'rate');
    }

    // --- Platform / Trainer / Content.
    [$insql, $inparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'c1');
    $maps = $DB->get_records_select('local_csat_dimmap', "courseid $insql", $inparams);
    if (empty($maps)) {
        return ['scored' => 0, 'totalpoints' => 0, 'submissions' => 0, 'rate' => 0];
    }

    $mapindex = [];
    foreach ($maps as $m) {
        $mapindex[$m->courseid . '-' . $m->source . '-' . $m->questionid] = $m->dimensionid;
    }

    $byusercourse = [];

    // Feedback.
    $sql = "
        SELECT fv.id, fc.userid, f.course AS courseid, fi.id AS qid, CAST(fv.value AS SIGNED) AS rating
          FROM {feedback} f
          JOIN {feedback_item} fi ON fi.feedback = f.id AND fi.typ = 'multichoicerated'
          JOIN {feedback_completed} fc ON fc.feedback = f.id
          JOIN {feedback_value} fv ON fv.completed = fc.id AND fv.item = fi.id
         WHERE f.course $insql
    ";
    $frows = $DB->get_records_sql($sql, $inparams);
    foreach ($frows as $r) {
        $key = $r->courseid . '-feedback-' . $r->qid;
        if (($mapindex[$key] ?? '') === $item) {
            $uc = $r->userid . '-' . $r->courseid;
            if (!isset($byusercourse[$uc])) {
                $byusercourse[$uc] = ['scored' => 0];
            }
            if ((int)$r->rating >= 4) {
                $byusercourse[$uc]['scored']++;
            }
        }
    }

    // Questionnaire.
    if ($DB->get_manager()->table_exists('questionnaire')) {
        $sql = "
            SELECT qrr.id, qr.userid, cm.course AS courseid, qq.id AS qid, CAST(qrr.rankvalue AS SIGNED) AS rating
              FROM {questionnaire} qn
              JOIN {course_modules} cm ON cm.instance = qn.id
              JOIN {modules} m ON m.id = cm.module AND m.name = 'questionnaire'
              JOIN {questionnaire_survey} qs ON qs.id = qn.sid
              JOIN {questionnaire_question} qq ON qq.surveyid = qs.id
              JOIN {questionnaire_response} qr ON qr.survey_id = qs.id
              JOIN {questionnaire_response_rank} qrr ON qrr.response_id = qr.id AND qrr.question_id = qq.id
             WHERE cm.course $insql
        ";
        $qrows = $DB->get_records_sql($sql, $inparams);
        foreach ($qrows as $r) {
            $key = $r->courseid . '-questionnaire-' . $r->qid;
            if (($mapindex[$key] ?? '') === $item) {
                $uc = $r->userid . '-' . $r->courseid;
                if (!isset($byusercourse[$uc])) {
                    $byusercourse[$uc] = ['scored' => 0];
                }
                if ((int)$r->rating >= 4) {
                    $byusercourse[$uc]['scored']++;
                }
            }
        }
    }

    $submissions  = count($byusercourse);
    $scored       = array_sum(array_column($byusercourse, 'scored'));

    $multipliers = [
        'platform' => 1,
        'trainer'  => 5,
        'content'  => 2,
    ];
    $mult = $multipliers[$item] ?? 1;

    $totalpoints = $submissions * $mult;
    $rate = $totalpoints > 0 ? round(($scored / $totalpoints) * 100, 2) : 0;

    return compact('scored', 'totalpoints', 'submissions', 'rate');
}

/**
 * Build a global list of unique question headers (texts) from mapped feedback/questionnaire questions.
 *
 * @param array $courseids
 * @return array Indexed array of unique question texts (in order).
 */
function local_csat_report_get_global_question_headers(array $courseids): array {
    global $DB;

    if (empty($courseids)) {
        return [];
    }

    [$insql, $inparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED);

    $questions = [];

    // Feedback questions
    $fbsql = "
        SELECT DISTINCT TRIM(fi.name) AS qtext
          FROM {feedback_item} fi
          JOIN {feedback} f ON f.id = fi.feedback
         WHERE fi.typ = 'multichoicerated' AND f.course $insql
    ";
    foreach ($DB->get_fieldset_sql($fbsql, $inparams) as $qtext) {
        $qtext = trim($qtext);
        if ($qtext !== '') {
            $questions[$qtext] = $qtext;
        }
    }

    // Questionnaire questions
    if ($DB->get_manager()->table_exists('questionnaire_question')) {
        $qqsql = "
            SELECT DISTINCT TRIM(qq.name) AS qtext
              FROM {questionnaire_question} qq
              JOIN {questionnaire} qn ON qn.sid = qq.surveyid
              JOIN {course_modules} cm ON cm.instance = qn.id
              JOIN {modules} m ON m.id = cm.module AND m.name = 'questionnaire'
             WHERE cm.course $insql
        ";
        foreach ($DB->get_fieldset_sql($qqsql, $inparams) as $qtext) {
            $qtext = trim($qtext);
            if ($qtext !== '') {
                $questions[$qtext] = $qtext;
            }
        }
    }

    // Preserve order
    return array_values($questions);
}


/**
 * Build all submission-level rows for the Excel export sheet.
 *
 * @param array $courseids List of course IDs to include.
 * @param array $headers   Global question header map (questionid => questiontext).
 * @return array Rows ready for writing to Excel.
 */
 
function local_csat_report_get_submission_rows(array $courseids, array $headers): array {
    global $DB;

    if (empty($courseids)) {
        return [];
    }

    $rows = [];
    $globalquestions = array_values($headers);
    [$insql, $inparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'cid');

    // --- Fetch Feedback submissions ---
    $sql = "
        SELECT fv.id AS uniqueid, f.course, fi.id AS qid, fi.name AS qtext,
               fc.userid, fc.timemodified AS submitted, CAST(fv.value AS SIGNED) AS rating
          FROM {feedback} f
          JOIN {feedback_item} fi ON fi.feedback = f.id AND fi.typ = 'multichoicerated'
          JOIN {feedback_completed} fc ON fc.feedback = f.id
          JOIN {feedback_value} fv ON fv.completed = fc.id AND fv.item = fi.id
         WHERE f.course $insql
    ";
    $feedback = $DB->get_records_sql($sql, $inparams);

    // --- Fetch Questionnaire submissions (optional) ---
    $questionnaire = [];
    if ($DB->get_manager()->table_exists('questionnaire')) {
        $sqlq = "
            SELECT qrr.id AS uniqueid, cm.course, qq.id AS qid, qq.name AS qtext,
                   qr.userid, qr.submitted AS submitted, CAST(qrr.rankvalue AS SIGNED) AS rating
              FROM {questionnaire} qn
              JOIN {course_modules} cm ON cm.instance = qn.id
              JOIN {modules} m ON m.id = cm.module AND m.name = 'questionnaire'
              JOIN {questionnaire_survey} qs ON qs.id = qn.sid
              JOIN {questionnaire_question} qq ON qq.surveyid = qs.id
              JOIN {questionnaire_response} qr ON qr.survey_id = qs.id
              JOIN {questionnaire_response_rank} qrr ON qrr.response_id = qr.id AND qrr.question_id = qq.id
             WHERE cm.course $insql
        ";
        $questionnaire = $DB->get_records_sql($sqlq, $inparams);
    }

    // Merge all submissions.
    $allsubs = array_merge($feedback, $questionnaire);
    if (empty($allsubs)) {
        return [];
    }

    // --- Caches to avoid repeated DB/API calls ---
    $usercache     = []; // userid => user record
    $usercfcache   = []; // userid => ['full_arabic_name'=>..., 'entity_type'=>...]
    $coursecache   = []; // courseid => ['fullname','shortname','start_human','end_human',...]
    $teachercache  = []; // courseid => "Teacher A, Teacher B"
    $tagcache      = []; // courseid => "tag1, tag2"
    $cfcache       = []; // courseid => ['contact_person'=>..., 'training_program_kind'=>..., ...]

    // Helper: course summary (cached).
    $getcourse = static function(int $courseid) use ($DB, &$coursecache) {
        if (!isset($coursecache[$courseid])) {
            $c = $DB->get_record('course', ['id' => $courseid],
                'id, fullname, shortname, startdate, enddate', IGNORE_MISSING);
            if (!$c) {
                $coursecache[$courseid] = null;
            } else {
                $start_ts = (int)($c->startdate ?? 0);
                $end_ts   = (int)($c->enddate ?? 0);
                $coursecache[$courseid] = [
                    'fullname'     => (string)($c->fullname ?? ''),
                    'shortname'    => (string)($c->shortname ?? ''),
                    'start_ts'     => $start_ts,
                    'end_ts'       => $end_ts,
                    'start_human'  => $start_ts ? userdate($start_ts, get_string('strftimedatetimeshort', 'langconfig')) : '',
                    'end_human'    => $end_ts ? userdate($end_ts,   get_string('strftimedatetimeshort', 'langconfig')) : '',
                ];
            }
        }
        return $coursecache[$courseid];
    };

    // Helper: teachers (by capability) as CSV (cached).
    $getteachers = static function(int $courseid) use (&$teachercache) {
        $context = \context_course::instance($courseid, IGNORE_MISSING);
        if (!array_key_exists($courseid, $teachercache)) {
            if (!$context) {
                $teachercache[$courseid] = '';
            } else {
                $canupdate = get_enrolled_users($context, 'moodle/course:update', 0, 'u.*', 'u.lastname ASC');
                $teachercache[$courseid] = $canupdate ? implode(', ', array_map('fullname', $canupdate)) : '';
            }
        }
        return $teachercache[$courseid];
    };

    // Helper: tags as CSV (cached, autoload-safe).
    $gettags = static function(int $courseid) use (&$tagcache, $DB) {
        if (!array_key_exists($courseid, $tagcache)) {
            $names = [];
            if (class_exists('\core_tag\api')) {
                try {
                    $tags = \core_tag\api::get_item_tags('core', 'course', $courseid);
                    foreach ($tags as $t) {
                        $names[] = $t->get_display_name();
                    }
                } catch (\Throwable $e) {
                    // fall through to SQL
                }
            }
            if (empty($names)) {
                $sql = "SELECT t.name
                          FROM {tag} t
                          JOIN {tag_instance} ti ON ti.tagid = t.id
                         WHERE ti.component = :component
                           AND ti.itemtype  = :itemtype
                           AND ti.itemid    = :itemid
                           AND (t.flag IS NULL OR t.flag = 0)
                      ORDER BY t.name ASC";
                $params = ['component' => 'core', 'itemtype' => 'course', 'itemid' => $courseid];
                $names = $DB->get_fieldset_sql($sql, $params);
            }
            $tagcache[$courseid] = implode(', ', $names);
        }
        return $tagcache[$courseid];
    };

    // Helper: course custom fields (formatted, cached).
    $getcfs = static function(int $courseid) use (&$cfcache) {
        if (!array_key_exists($courseid, $cfcache)) {
            $wanted = ['contact_person','training_program_kind','department','course_kind','course_location'];
            $handler = \core_course\customfield\course_handler::create();
            $instances = $handler->get_instance_data($courseid, true);
            $vals = [];
            foreach ($instances as $data) {
                $field = $data->get_field(); // \core_customfield\field_controller
                $sn = $field->get('shortname');
                if (!in_array($sn, $wanted, true)) {
                    continue;
                }
                if (method_exists($data, 'export_value')) {
                    $vals[$sn] = (string)$data->export_value();
                    continue;
                }
                // Fallback: raw value + mapping for select.
                $raw = $data->get_value();
                $valstr = '';
                $type = (string)$field->get('type');
                if ($type === 'select') {
                    $cfg = $field->get_configdata(); // array
                    $options = [];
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
                    $key = is_scalar($raw) ? (string)$raw : '';
                    $valstr = $options[$key] ?? (string)$key;
                } else {
                    if (is_scalar($raw)) {
                        $valstr = (string)$raw;
                    } else if (is_array($raw)) {
                        $valstr = implode(', ', array_map('strval', $raw));
                    } else {
                        $valstr = '';
                    }
                }
                $vals[$sn] = $valstr;
            }
            $cfcache[$courseid] = $vals;
        }
        return $cfcache[$courseid];
    };

    // Helper: USER custom profile fields by shortname (cached).
    $getusercfs = static function(int $userid, array $shortnames) use (&$usercfcache, $DB) {
        if (!isset($usercfcache[$userid])) {
            $usercfcache[$userid] = [];
        }
        // Figure out which shortnames we still need for this user.
        $missing = array_diff($shortnames, array_keys($usercfcache[$userid]));
        if (!empty($missing)) {
            list($insql, $inparams) = $DB->get_in_or_equal($missing, SQL_PARAMS_NAMED, 'uf_');
            $sql = "SELECT f.shortname, COALESCE(d.data, '') AS data
                      FROM {user_info_field} f
                 LEFT JOIN {user_info_data} d
                        ON d.fieldid = f.id AND d.userid = :uid
                     WHERE f.shortname $insql";
            $params = ['uid' => $userid] + $inparams;
            $recs = $DB->get_records_sql($sql, $params);
            foreach ($recs as $r) {
                $usercfcache[$userid][$r->shortname] = (string)$r->data;
            }
            // If any still missing (no row in DB), ensure empty string.
            foreach ($missing as $sn) {
                if (!array_key_exists($sn, $usercfcache[$userid])) {
                    $usercfcache[$userid][$sn] = '';
                }
            }
        }
        return array_intersect_key($usercfcache[$userid], array_flip($shortnames));
    };

    // --- Build rows per (userid, courseid) and merge ratings ---
    $bucket = []; // key = "userid-courseid" => ['data'=>[], 'ratings'=>[]]

    foreach ($allsubs as $s) {
        $userid = (int)$s->userid;
        $courseid = (int)$s->course;
        if (!$userid || !$courseid) {
            continue;
        }
        $key = $userid . '-' . $courseid;

        if (!isset($bucket[$key])) {
            // User.
            if (!isset($usercache[$userid])) {
                $usercache[$userid] = $DB->get_record_sql("
                    SELECT id, firstname, lastname, email, department, phone1, phone2,
                           firstnamephonetic, lastnamephonetic, middlename, alternatename
                      FROM {user}
                     WHERE id = :uid
                ", ['uid' => $userid]);
            }
            $user = $usercache[$userid];
            if (!$user) {
                continue;
            }

            // Course info.
            $ci = $getcourse($courseid);
            if (!$ci) {
                continue;
            }

            // Teachers, tags, course custom fields.
            $teachername = $getteachers($courseid);
            $tagcsv      = $gettags($courseid);
            $cfs         = $getcfs($courseid);

            // NEW: user custom profile fields (right after Email)
            $ucfs = $getusercfs($userid, ['full_arabic_name', 'entity_type']);
            $full_arabic_name = $ucfs['full_arabic_name'] ?? '';
            $entity_type      = $ucfs['entity_type'] ?? '';

            // Base metadata columns.
            $fullname = fullname($user);
            $email    = $user->email ?? '';
            $dept     = $user->department ?? '';
            $mobile   = $user->phone1 ?: $user->phone2;
            $submitted = $s->submitted ?? time();
            $datestr   = userdate($submitted, '%Y-%m-%d');

            $bucket[$key] = [
                'data' => [
		    $fullname,                 // Learner name
		    $full_arabic_name,         // Custom profile: full_arabic_name
		    $email,                    // Email
		    $datestr,                  // Submission date
		    $teachername,              // Trainer(s)
                    $entity_type,              // Custom profile: entity_type
                    $dept,                     // User department (profile)
                    $mobile,                   // User mobile
                    $ci['fullname'],           // Course name
                    $ci['shortname'],          // Course shortname
                    $ci['start_human'],        // Course start date (human)
                    $ci['end_human'],          // Course end date (human)
                    $tagcsv,                   // Tags (CSV)
                    $cfs['contact_person']           ?? '',
                    $cfs['training_program_kind']    ?? '',
                    $cfs['department']               ?? '',
                    $cfs['course_kind']              ?? '',
                    $cfs['course_location']          ?? '',
                ],
                'ratings' => array_fill(0, count($globalquestions), ''),
            ];
        }

        // Map rating into the correct question column (case-insensitive match by text).
        $qtext  = trim(\core_text::strtolower((string)$s->qtext));
        $rating = (int)$s->rating;
        foreach ($globalquestions as $i => $globalq) {
            if ($qtext === trim(\core_text::strtolower((string)$globalq))) {
                $bucket[$key]['ratings'][$i] = $rating;
                break;
            }
        }
    }

    // Flatten to rows.
    $finalrows = [];
    foreach ($bucket as $entry) {
        $finalrows[] = array_merge($entry['data'], $entry['ratings']);
    }

    return $finalrows;
}
