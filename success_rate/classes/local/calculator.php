<?php
namespace local_success_rate\local;

defined('MOODLE_INTERNAL') || die();

class calculator {

    /**
     * Computes metrics for a single course.
     *
     * @param int $courseid
     * @return array|null
     */
    public function compute_course_metrics(int $courseid) {
        global $DB;

        $course = get_course($courseid);
        if (!$course) {
            return null;
        }

        $mapping = $DB->get_record('local_success_rate_map', ['courseid' => $courseid]);
        if (!$mapping) {
            return null;
        }

        $preitem = $DB->get_record('grade_items', ['id' => $mapping->preitemid]);
        $postitem = $DB->get_record('grade_items', ['id' => $mapping->postitemid]);
        if (!$preitem || !$postitem) {
            return null;
        }

        $context = \context_course::instance($courseid);

        // Only students
        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
        $students = get_role_users($studentrole, $context, false, 'u.*');

        // Metrics
        $countboth = 0;
        $sum_pre = $sum_pre_pct = 0;
        $sum_post = $sum_post_pct = 0;
        $sum_impr = $sum_exec = 0;
        $successcount = 0;

        foreach ($students as $user) {
            $pre = $DB->get_field('grade_grades', 'finalgrade',
                ['itemid' => $mapping->preitemid, 'userid' => $user->id]);

            $post = $DB->get_field('grade_grades', 'finalgrade',
                ['itemid' => $mapping->postitemid, 'userid' => $user->id]);

            if ($pre === false || $post === false || $pre === null || $post === null) {
                continue;
            }

            $pre_pct = ($pre / $preitem->grademax) * 100;
            $post_pct = ($post / $postitem->grademax) * 100;

            $impr = $post_pct - $pre_pct;
            $exec = ($pre_pct > 0) ? (($post_pct - $pre_pct) / $pre_pct) * 100 : 0;

            // Count
            $countboth++;

            $sum_pre += $pre;
            $sum_pre_pct += $pre_pct;

            $sum_post += $post;
            $sum_post_pct += $post_pct;

            $sum_impr += $impr;
            $sum_exec += $exec;

            if ($impr >= 0) {
                $successcount++;
            }
        }

        // Category
        $category = $DB->get_field('course_categories', 'name', ['id' => $course->category]);

        // Compute averages
        $avg_pre_raw = $avg_pre_percent = $avg_post_raw = $avg_post_percent = $avg_improvement = $avg_exec = $success_rate = 0;

        if ($countboth > 0) {
            $avg_pre_raw     = round($sum_pre / $countboth, 2);
            $avg_pre_percent = round($sum_pre_pct / $countboth, 2);

            $avg_post_raw     = round($sum_post / $countboth, 2);
            $avg_post_percent = round($sum_post_pct / $countboth, 2);

            $avg_improvement = round($sum_impr / $countboth, 2);
            $avg_exec        = round($sum_exec / $countboth, 2);

            $success_rate = round(($successcount / $countboth) * 100, 2);
        }

        return [
            'courseid' => $courseid,
            'fullname' => $course->fullname,
            'shortname' => $course->shortname,
            'category' => $category,

            'studentsboth' => $countboth,

            'avg_pre_raw' => $avg_pre_raw,
            'avg_pre_percent' => $avg_pre_percent,
            'avg_post_raw' => $avg_post_raw,
            'avg_post_percent' => $avg_post_percent,

            'avg_improvement' => $avg_improvement,
            'avg_executive' => $avg_exec,
            'success_rate' => $success_rate,

            'reporturl' => new \moodle_url('/local/success_rate/index.php', ['courseid' => $courseid]),
            'exporturl' => new \moodle_url('/local/success_rate/system_export.php')
        ];
    }
}

