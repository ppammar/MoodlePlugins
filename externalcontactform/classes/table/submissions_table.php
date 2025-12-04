<?php
namespace local_externalcontactform\table;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/tablelib.php');

class submissions_table extends \table_sql {
    public function __construct($uniqueid) {
        parent::__construct($uniqueid);

        // Keep friendly column ids; we’ll render them ourselves.
        $this->define_columns(['timecreated','user','email','phone','beneficiarytype','requesttype','requesttitle','status','view']);
        $this->define_headers([
            get_string('time'),
            get_string('user'),
            get_string('field:email', 'local_externalcontactform'),
            get_string('field:mobile', 'local_externalcontactform'),
            get_string('field:beneficiarytype', 'local_externalcontactform'),
            get_string('field:requesttype', 'local_externalcontactform'),
            get_string('field:title', 'local_externalcontactform'),
            get_string('status', 'local_externalcontactform'),
            get_string('view')
        ]);
        $this->sortable(true, 'timecreated', SORT_DESC);
        $this->no_sorting('view');

        // Select the actual DB fields.
        $fields = "s.id, s.timecreated, s.userid, s.userfullname, s.useremail, s.userphone, s.beneficiarytype, s.requesttype, s.requesttitle, s.status";
        $from   = "{local_externalcontactform_subm} s";
        $this->set_sql($fields, $from, "1=1", []);
        $this->define_baseurl(new \moodle_url('/local/externalcontactform/manage.php'));
    }

    public function col_timecreated($row) {
        return userdate($row->timecreated);
    }

    public function col_user($row) {
        if (!empty($row->userid)) {
            return \html_writer::link(
                new \moodle_url('/user/profile.php', ['id'=>$row->userid]),
                s($row->userfullname)
            );
        }
        return s($row->userfullname);
    }

    // Map to real fields from SQL.
    public function col_email($row) {
        return s($row->useremail);
    }
    public function col_phone($row) {
        return s($row->userphone);
    }

    // Optional: show human labels for enums.
    public function col_beneficiarytype($row) {
        $map = [
            'gov'        => get_string('beneficiary:gov', 'local_externalcontactform'),
            'private'    => get_string('beneficiary:private', 'local_externalcontactform'),
            'individual' => get_string('beneficiary:individual', 'local_externalcontactform'),
        ];
        return $map[$row->beneficiarytype] ?? s($row->beneficiarytype);
    }
    public function col_requesttype($row) {
        $map = [
            'suggestion' => get_string('request:suggestion', 'local_externalcontactform'),
            'complaint'  => get_string('request:complaint',  'local_externalcontactform'),
            'inquiry'    => get_string('request:inquiry',    'local_externalcontactform'),
            'request'    => get_string('request:request',    'local_externalcontactform'),
        ];
        return $map[$row->requesttype] ?? s($row->requesttype);
    }

    public function col_status($row) {
        return s($row->status);
    }

    public function col_view($row) {
        $url = new \moodle_url('/local/externalcontactform/view.php', ['id' => $row->id]);
        return \html_writer::link($url, get_string('view'));
    }
}
