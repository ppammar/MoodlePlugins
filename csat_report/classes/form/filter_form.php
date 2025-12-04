<?php
namespace local_csat_report\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Site CSAT filter form: Category, Course (phrase), Shortname, Department, Trainer, Date range.
 */
class filter_form extends \moodleform {
    public function definition() {
        $mform = $this->_form;

        // Custom data passed from index.php.
        $cd = $this->_customdata ?? [];
        $categoryid   = (int)($cd['categoryid'] ?? 0);
        $q            = (string)($cd['q'] ?? '');
        $shortname    = (string)($cd['shortname'] ?? '');   // NEW
        $deptvalue    = (string)($cd['department'] ?? '');
        $deptoptions  = (array)($cd['departmentoptions'] ?? []);
        $trainerid    = (int)($cd['trainerid'] ?? 0);
        $traineropts  = (array)($cd['traineroptions'] ?? []);
        $datefrom     = (int)($cd['datefrom'] ?? 0);
        $dateto       = (int)($cd['dateto'] ?? 0);

        // ---- Category select ----
        $catoptions = [0 => get_string('allcategories', 'local_csat_report')];
        $cats = \core_course_category::make_categories_list();
        if (!empty($cats)) {
            $catoptions += $cats;
        }
        $mform->addElement('select', 'categoryid', get_string('filtercategory', 'local_csat_report'), $catoptions);
        $mform->setDefault('categoryid', $categoryid);

        // ---- Course name search (fullname) ----
        $mform->addElement('text', 'q', get_string('filtercourse', 'local_csat_report'),
            ['size' => 32, 'placeholder' => get_string('filtercourse', 'local_csat_report')]);
        $mform->setType('q', PARAM_TEXT);
        $mform->setDefault('q', $q);

        // ---- NEW: Course shortname (exact match) ----
        $mform->addElement('text', 'shortname', get_string('filtercourseshortname', 'local_csat_report'),
            ['size' => 20, 'placeholder' => get_string('filtercourseshortname', 'local_csat_report')]);
        $mform->setType('shortname', PARAM_TEXT);
        $mform->setDefault('shortname', $shortname);

        // ---- Department ----
        if (empty($deptoptions)) {
            $deptoptions = ['' => get_string('alldepartments', 'local_csat_report')];
        }
        $mform->addElement('select', 'department', get_string('filterdepartment', 'local_csat_report'), $deptoptions);
        $mform->setDefault('department', $deptvalue);

        // ---- Trainer filter ----
        if (empty($traineropts)) {
            $traineropts = [0 => get_string('alltrainers', 'local_csat_report')];
        } else {
            $traineropts = [0 => get_string('alltrainers', 'local_csat_report')] + $traineropts;
        }
        $mform->addElement('select', 'trainerid', get_string('filtertrainer', 'local_csat_report'), $traineropts);
        $mform->setDefault('trainerid', $trainerid);

        // ---- Date range ----
        $mform->addElement('date_selector', 'datefrom', get_string('filterdatefrom', 'local_csat_report'), ['optional' => true]);
        $mform->setType('datefrom', PARAM_INT);
        if ($datefrom > 0) {
            $mform->setDefault('datefrom', $datefrom);
        }

        $mform->addElement('date_selector', 'dateto', get_string('filterdateto', 'local_csat_report'), ['optional' => true]);
        $mform->setType('dateto', PARAM_INT);
        if ($dateto > 0) {
            $mform->setDefault('dateto', $dateto);
        }

        // ---- Buttons ----
        $buttonarray = [];
        $buttonarray[] = $mform->createElement('submit', 'apply', get_string('filterapply', 'local_csat_report'));
        $reseturl = new \moodle_url('/local/csat_report/index.php');
        $buttonarray[] = $mform->createElement('button', 'resetbtn', get_string('filterreset', 'local_csat_report'), [
            'onclick' => "window.location.href='{$reseturl->out(false)}'; return false;"
        ]);
        $mform->addGroup($buttonarray, 'buttonar', '', [' '], false);

        // Preserve pagination state.
        $mform->addElement('hidden', 'page');
        $mform->setType('page', PARAM_INT);
        $mform->setDefault('page', (int)optional_param('page', 0, PARAM_INT));
    }
}
