<?php
namespace local_traineravailability;

defined('MOODLE_INTERNAL') || die();

class time_window_provider {

    protected \stdClass $config;

    public function __construct(\stdClass $config) {
        $this->config = $config;
    }

    public function get_course_timewindow(\stdClass $course): ?\stdClass {

        if (empty($course->startdate) || empty($course->enddate)) {
            return null;
        }

        $buffer = ((int)($this->config->bufferminutes ?? 0)) * 60;

        $start = $course->startdate - $buffer;
        $end   = $course->enddate + $buffer;

        $w = new \stdClass();
        $w->start = max(0, $start);
        $w->end   = max($w->start, $end);

        return $w;
    }
}
