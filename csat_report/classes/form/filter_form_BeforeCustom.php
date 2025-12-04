<?php
namespace local_csat_report\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

class filter_form extends \moodleform {
    public function definition() {
        $mform = $this->_form;

        // Params passed from index.php (optional).
        $customdata = $this->_customdata ?? [];
        $categoryid = (int)($customdata['categoryid'] ?? 0);
        $q          = (string)($customdata['q'] ?? '');

        // Category dropdown (All categories + nested).
        $options = [0 => get_string('allcategories', 'local_csat_report')];
        // core_course_category autoloads, no include needed.
        $cats = \core_course_category::make_categories_list();
        if (!empty($cats)) {
            $options += $cats;
        }
        $mform->addElement('select', 'categoryid', get_string('filtercategory', 'local_csat_report'), $options);
        $mform->setDefault('categoryid', $categoryid);

        // Course search (text input).
        $mform->addElement('text', 'q', get_string('filtercourse', 'local_csat_report'), ['size' => 32, 'placeholder' => get_string('filtercourse', 'local_csat_report')]);
        $mform->setType('q', PARAM_TEXT);
        $mform->setDefault('q', $q);

        // Buttons.
        $buttonarray = [];
        $buttonarray[] = $mform->createElement('submit', 'apply', get_string('filterapply', 'local_csat_report'));
        $reseturl = new \moodle_url('/local/csat_report/index.php');
        $buttonarray[] = $mform->createElement('button', 'resetbtn', get_string('filterreset', 'local_csat_report'), [
            'onclick' => "window.location.href='{$reseturl->out(false)}'; return false;"
        ]);
        $mform->addGroup($buttonarray, 'buttonar', '', [' '], false);

        // Keep page param if present (useful when coming back from pagination).
        $mform->addElement('hidden', 'page');
        $mform->setType('page', PARAM_INT);
        $mform->setDefault('page', (int)optional_param('page', 0, PARAM_INT));
    }
}
