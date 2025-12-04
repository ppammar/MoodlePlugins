<?php
namespace local_csat_report\output;

defined('MOODLE_INTERNAL') || die();

use plugin_renderer_base;
use core\chart_pie;
use core\chart_bar;

class renderer extends plugin_renderer_base {

    /** Dimension ID → lang string key (kept for reference, not directly used) */
    private static array $dimensionlabels = [
        'general'   => 'general',
        'trainer'   => 'trainer',
        'content'   => 'content',
        'platform'  => 'platform',
    ];

    /** Pie chart for CSAT distribution */
    public function csat_pie(int $satisfied, int $neutral, int $dissatisfied, string $title): string {
        $chart = new chart_pie();
        $chart->set_title($title);
        $chart->add_series(new \core\chart_series('', [
            $satisfied, $neutral, $dissatisfied
        ]));
        $chart->set_labels([
            get_string('satisfied', 'local_csat_report'),
            get_string('neutral', 'local_csat_report'),
            get_string('dissatisfied', 'local_csat_report')
        ]);
        return $this->render($chart);
    }

    /** Likert averages bar (per question) */
    public function likert_bar(array $items, string $title): string {
        $labels = array_map(fn($i) => format_string($i['questionname']), $items);
        $values = array_map(fn($i) => (float)$i['avgvalue'], $items);

        $chart = new chart_bar();
        $chart->set_title($title);
        $series = new \core\chart_series(get_string('likertaverages', 'local_csat_report'), $values);
        $chart->add_series($series);
        $chart->set_labels($labels);

        return $this->render_from_template('local_csat_report/likert_bar', [
            'title'      => $title,
            'labelsjson' => json_encode($labels, JSON_UNESCAPED_UNICODE),
            'valuesjson' => json_encode($values),
            'uniqid'     => \html_writer::random_id('likert'),
        ]);
    }

    /** Overall KPI cards */
    public function overall_cards(array $summary): string {
        return $this->render_from_template('local_csat_report/overall_cards', $summary);
    }

    /** Dimension breakdown bar chart */
    public function dimension_bar(array $dimrows, string $title): string {
        $labels = [];
        $values = [];

        foreach ($dimrows as $dimid => $row) {
            $labels[] = get_string('dimension_' . $dimid, 'local_csat_report');
            $values[] = (float)($row->csatpercent ?? 0);
        }

        return $this->render_from_template('local_csat_report/dimension_bar', [
            'title'      => $title,
            'labelsjson' => json_encode($labels, JSON_UNESCAPED_UNICODE),
            'valuesjson' => json_encode($values),
            'uniqid'     => \html_writer::random_id('dim'),
        ]);
    }

    /** Dimension table */
    public function dimension_table(array $dimrows): string {
        $rows = [];
        foreach ($dimrows as $row) {
            $rows[] = [
                'dimension'   => get_string('dimension_' . $row->dimensionid, 'local_csat_report'),
                'satisfied'   => (int)($row->satisfied ?? 0),
                'neutral'     => (int)($row->neutral ?? 0),
                'dissatisfied'=> (int)($row->dissatisfied ?? 0),
                'total'       => (int)($row->total ?? 0),
                'csatpercent' => (float)($row->csatpercent ?? 0),
            ];
        }

        return $this->render_from_template('local_csat_report/dimension_table', [
            'rows' => $rows,
        ]);
    }

    /** Likert averages by dimension */
    public function likert_bar_dimension(array $items, string $title): string {
        $uniqid = \html_writer::random_id('likertdim');
        $labels = [];
        $values = [];

        foreach ($items as $it) {
            $labels[] = get_string('dimension_' . $it['dimensionid'], 'local_csat_report');
            $values[] = $it['avgvalue'];
        }

        return $this->render_from_template('local_csat_report/likert_bar', [
            'title'      => $title,
            'labelsjson' => json_encode($labels, JSON_UNESCAPED_UNICODE),
            'valuesjson' => json_encode($values),
            'uniqid'     => $uniqid,
        ]);
    }

    /** Site-level dashboard wrapper */
    public function site_dashboard(array $context): string {
        return $this->render_from_template('local_csat_report/dashboard', $context);
    }

    /** Course-level dashboard wrapper */
    public function course_dashboard(array $context): string {
        return $this->render_from_template('local_csat_report/course_dashboard', $context);
    }

    /** Empty state message */
    public function empty_state(string $message): string {
        return $this->render_from_template('local_csat_report/empty', ['message' => $message]);
    }

    /** Static UI (summary tables) */
/*  
public function dimension_summary_ui(array $breakdowns): string {
    $tables = [];
    $order = ['general', 'platform', 'trainer', 'content'];

    foreach ($order as $dim) {
        if (!isset($breakdowns[$dim])) {
            continue;
        }
        $tables[] = [
            'id'          => $dim,
            'title'       => get_string('dimension_' . $dim, 'local_csat_report'),
            'scored'      => $breakdowns[$dim]['scored'] ?? 0,
            'totalpoints' => $breakdowns[$dim]['totalpoints'] ?? 0,
            'submissions' => $breakdowns[$dim]['submissions'] ?? 0,
            'rate'        => $breakdowns[$dim]['rate'] ?? 0,
        ];
    }

    return $this->render_from_template('local_csat_report/dimension_summary', [
        'tables' => $tables,
    ]);
}
 */
public function dimension_summary_ui(array $breakdowns): string {
    return $this->render_from_template('local_csat_report/dimension_summary', [
        'general'  => $breakdowns['general']  ?? null,
        'platform' => $breakdowns['platform'] ?? null,
        'trainer'  => $breakdowns['trainer']  ?? null,
        'content'  => $breakdowns['content']  ?? null,
    ]);
}
    
    
}
