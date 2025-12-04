<?php
namespace local_success_rate\output;

defined('MOODLE_INTERNAL') || die();

/**
 * Builds data for the per-course Success Rate report.
 */
class report_table {

    protected $courseid;
    protected $mapping;

    public function __construct(int $courseid) {
        global $DB;
        $this->courseid = $courseid;
        $this->mapping  = $DB->get_record('local_success_rate_map', ['courseid' => $courseid]);
    }

    /**
     * Returns rows + averages + KPIs.
     */
    public function get_data(): array {
        global $DB;

        if (!$this->mapping) {
            return [
                'rows'        => [],
                'averagerow'  => [],
                'groupraw'    => '0%',
                'groupexec'   => '0%',
                'successrate' => '0%',
            ];
        }

        $preitem  = $DB->get_record('grade_items', ['id' => $this->mapping->preitemid]);
        $postitem = $DB->get_record('grade_items', ['id' => $this->mapping->postitemid]);

        if (!$preitem || !$postitem || $preitem->grademax == 0 || $postitem->grademax == 0) {
            return [
                'rows'        => [],
                'averagerow'  => [],
                'groupraw'    => '0%',
                'groupexec'   => '0%',
                'successrate' => '0%',
            ];
        }

        $context = \context_course::instance($this->courseid);

        // Fetch only STUDENTS.
        $studentroleid = $DB->get_field('role', 'id', ['shortname' => 'student']);
        $students = get_role_users($studentroleid, $context, false, 'u.*', 'u.lastname, u.firstname');

        if (!$students) {
            return [
                'rows'        => [],
                'averagerow'  => [],
                'groupraw'    => '0%',
                'groupexec'   => '0%',
                'successrate' => '0%',
            ];
        }

        $rows = [];

        // Averages (only students who have BOTH grades)
        $sum_pre_raw = 0.0;
        $sum_post_raw = 0.0;
        $sum_pre_pct = 0.0;
        $sum_post_pct = 0.0;
        $sum_impr = 0.0;
        $sum_exec = 0.0;

        $countboth = 0;
        $successcount = 0;

        $premax = (float)$preitem->grademax;
        $postmax = (float)$postitem->grademax;
        $dec = (int)$this->mapping->decimals;
        $allowneg = (int)$this->mapping->allownegative;

        foreach ($students as $user) {
            $preval = $DB->get_field('grade_grades', 'finalgrade',
                ['itemid' => $this->mapping->preitemid, 'userid' => $user->id]);

            $postval = $DB->get_field('grade_grades', 'finalgrade',
                ['itemid' => $this->mapping->postitemid, 'userid' => $user->id]);

            $haspre  = ($preval !== null && $preval !== false);
            $haspost = ($postval !== null && $postval !== false);

            // Defaults
            $quiz1percent = 0;
            $quiz2percent = 0;
            $improvement  = 0;
            $exec         = 0;

            if ($haspre) {
                $quiz1percent = ($preval / $premax) * 100;
            }
            if ($haspost) {
                $quiz2percent = ($postval / $postmax) * 100;
            }

            if ($haspre && $haspost) {
                // Raw improvement (for KPIs)
                $rawimpr = $quiz2percent - $quiz1percent;

                // Display improvement
                $improvement = round($rawimpr, $dec);

                // Executive
                if ($quiz1percent > 0) {
                    $exec = round((($quiz2percent - $quiz1percent) / $quiz1percent) * 100, $dec);
                } else {
                    $exec = 0;
                }

                // Clamp if negatives are not allowed
                if (!$allowneg) {
                    if ($improvement < 0) { $improvement = 0; }
                    if ($exec < 0) { $exec = 0; }
                }

                // Averages
                $countboth++;

                $sum_pre_raw   += (float)$preval;
                $sum_post_raw  += (float)$postval;
                $sum_pre_pct   += $quiz1percent;
                $sum_post_pct  += $quiz2percent;
                $sum_impr      += $improvement;
                $sum_exec      += $exec;

                // Success count uses RAW improvement (not clamped)
                if ($rawimpr >= 0) {
                    $successcount++;
                }
            }

            // UI values
            $rows[] = [
                'fullname'      => fullname($user),
                'email'         => $user->email,
                'quiz1'         => $haspre  ? number_format((float)$preval, $dec) : number_format(0, $dec),
                'quiz1percent'  => round($quiz1percent, $dec) . '%',
                'quiz2'         => $haspost ? number_format((float)$postval, $dec) : number_format(0, $dec),
                'quiz2percent'  => round($quiz2percent, $dec) . '%',
                'improvement'   => $improvement . '%',
                'executive'     => $exec . '%',
            ];
        }

        // Averages row
        $averagerow = [];
        $groupraw   = '0%';
        $groupexec  = '0%';
        $successpct = '0%';

        if ($countboth > 0) {
            $avg_pre_raw     = round($sum_pre_raw / $countboth, $dec);
            $avg_pre_percent = round($sum_pre_pct / $countboth, $dec);
            $avg_post_raw    = round($sum_post_raw / $countboth, $dec);
            $avg_post_percent= round($sum_post_pct / $countboth, $dec);
            $avg_impr        = round($sum_impr / $countboth, $dec);
            $avg_exec        = round($sum_exec / $countboth, $dec);

            $averagerow = [
                'avg_quiz1'        => $avg_pre_raw,
                'avg_quiz1percent' => $avg_pre_percent . '%',
                'avg_quiz2'        => $avg_post_raw,
                'avg_quiz2percent' => $avg_post_percent . '%',
                'avg_improvement'  => $avg_impr . '%',
                'avg_executive'    => $avg_exec . '%',
            ];

            // KPIs
            $groupraw   = $avg_impr . '%';
            $groupexec  = $avg_exec . '%';
            $successpct = round(($successcount / $countboth) * 100, $dec) . '%';
        }

        return [
            'rows'        => $rows,
            'averagerow'  => $averagerow,
            'groupraw'    => $groupraw,
            'groupexec'   => $groupexec,
            'successrate' => $successpct,
        ];
    }
}

