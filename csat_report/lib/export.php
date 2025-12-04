<?php
namespace local_csat_report\lib;

defined('MOODLE_INTERNAL') || die();

class export_helper {

    /**
     * CSV export (Summary + Dimensions + Courses).
     */
    public static function export_csv(string $filenamebase, array $summary, array $dimrows, array $courseheaders, array $courserows): void {
        global $CFG;
        require_once($CFG->libdir . '/csvlib.class.php');
        $csv = new \csv_export_writer();
        $csv->set_filename(self::safe_filename($filenamebase));
	
        // Summary block.
        $csv->add_data(['Summary']);
        foreach ($summary as $k => $v) {
            $csv->add_data([$k, $v]);
        }
        $csv->add_data([]); // blank line

        // Dimension block.
        if (!empty($dimrows)) {
            $csv->add_data(['Satisfaction Breakdown by Dimension']);
            $csv->add_data(['Dimension','Scored Points','Total Points','Submissions','Satisfaction Rate']);
            foreach ($dimrows as $dimid => $r) {
                $csv->add_data([
                    $dimid,
                    $r['scored'] ?? 0,
                    $r['totalpoints'] ?? 0,
                    $r['submissions'] ?? 0,
                    $r['rate'] ?? 0
                ]);
            }
            $csv->add_data([]);
        }

        // Course block.
        if (!empty($courseheaders)) {
            $csv->add_data($courseheaders);
        }
        foreach ($courserows as $r) {
            $csv->add_data(array_values($r));
        }

        $csv->download_file();
        exit;
    }

    /**
     * XLS export with multiple sheets.
     */
    public static function export_xls(string $filenamebase, array $summary, array $dimrows, array $courseheaders, array $courserows): void {
        global $CFG;
        require_once($CFG->libdir . '/excellib.class.php');

        $filename = self::safe_filename($filenamebase) . '.xls';
        $workbook = new \MoodleExcelWorkbook($filename);

        // Summary sheet.
        $ws1 = $workbook->add_worksheet('Summary');
        $row = 0;
        foreach ($summary as $k => $v) {
            $ws1->write_string($row, 0, (string)$k);
            $ws1->write_string($row, 1, (string)$v);
            $row++;
        }

        // By Dimension sheet.
        if (!empty($dimrows)) {
            $ws2 = $workbook->add_worksheet('By Dimension');
            $ws2->write_row(0, 0, ['Dimension','Scored Points','Total Points','Submissions','Satisfaction Rate']);
            $row = 1;
            foreach ($dimrows as $dimid => $r) {
                $ws2->write_row($row++, 0, [
                    $dimid,
                    $r['scored'] ?? 0,
                    $r['totalpoints'] ?? 0,
                    $r['submissions'] ?? 0,
                    $r['rate'] ?? 0
                ]);
            }
        }

        // Courses sheet.
        $ws3 = $workbook->add_worksheet('Courses');
        if (!empty($courseheaders)) {
            $ws3->write_row(0, 0, $courseheaders);
        }
        $row = 1;
        foreach ($courserows as $r) {
            $ws3->write_row($row++, 0, array_values($r));
        }

        $workbook->close();
        exit;
    }

    /**
     * PDF export (Summary + Dimensions + Courses in one doc).
     */
    public static function export_pdf(string $filenamebase, string $title, array $summary, array $dimrows, array $courseheaders, array $courserows): void {
        global $CFG;
        require_once($CFG->libdir . '/pdflib.php');

        $pdf = new \pdf();
        $pdf->SetCreator('Moodle');
        $pdf->SetAuthor('CSAT Report');
        $pdf->SetTitle($title);
        $pdf->setFontSubsetting(true);
        $pdf->SetFont(self::pick_tcpdf_font(), '', 11);
        $pdf->AddPage();

        $html = '<h2>'.self::h($title).'</h2>';

        // Summary block.
        $html .= '<h3>Summary</h3><table border="1" cellpadding="4" cellspacing="0">';
        foreach ($summary as $k => $v) {
            $html .= '<tr><td>'.self::h($k).'</td><td>'.self::h((string)$v).'</td></tr>';
        }
        $html .= '</table><br>';

        // Dimension block.
        if (!empty($dimrows)) {
            $html .= '<h3>Satisfaction Breakdown by Dimension</h3><table border="1" cellpadding="4" cellspacing="0">';
            $html .= '<tr><th>Dimension</th><th>Scored Points</th><th>Total Points</th><th>Submissions</th><th>Satisfaction Rate</th></tr>';
            foreach ($dimrows as $dimid => $r) {
                $html .= '<tr>'.
                    '<td>'.self::h($dimid).'</td>'.
                    '<td>'.($r['scored'] ?? 0).'</td>'.
                    '<td>'.($r['totalpoints'] ?? 0).'</td>'.
                    '<td>'.($r['submissions'] ?? 0).'</td>'.
                    '<td>'.($r['rate'] ?? 0).'%</td>'.
                    '</tr>';
            }
            $html .= '</table><br>';
        }

        // Courses block.
        if (!empty($courseheaders)) {
            $html .= '<h3>Courses</h3><table border="1" cellpadding="4" cellspacing="0"><tr>';
            foreach ($courseheaders as $h) {
                $html .= '<th>'.self::h($h).'</th>';
            }
            $html .= '</tr>';
            foreach ($courserows as $r) {
                $html .= '<tr>';
                foreach (array_values($r) as $cell) {
                    $html .= '<td>'.self::h((string)$cell).'</td>';
                }
                $html .= '</tr>';
            }
            $html .= '</table>';
        }

        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->Output(self::safe_filename($filenamebase).'.pdf', 'D');
        exit;
    }

    // === helpers ===
    private static function pick_tcpdf_font(): string {
        global $CFG;
        $fontsdir = $CFG->libdir . '/tcpdf/fonts';
        foreach (['dejavusans','freeserif','freesans'] as $name) {
            if (file_exists($fontsdir.'/'.$name.'.php')) { return $name; }
        }
        return 'helvetica';
    }

    private static function contains_rtl(string $s): bool {
        return (bool) preg_match('/[\x{0590}-\x{05FF}\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}]/u', $s);
    }

    private static function safe_filename(string $base): string {
        $base = preg_replace('~[^A-Za-z0-9._-]+~', '_', trim($base));
        return $base ?: 'csat_report';
    }

    private static function h(string $s): string {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
