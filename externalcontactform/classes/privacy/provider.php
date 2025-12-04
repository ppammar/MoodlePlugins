<?php
namespace local_externalcontactform\privacy;

defined('MOODLE_INTERNAL') || die();

use core_privacy\local\metadata\collection;
use core_privacy\local\request\{approved_contextlist, contextlist, writer};

class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider {

    public static function get_metadata(collection $items): collection {
        $items->add_database_table('local_externalcontactform_subm', [
            'userid' => 'privacy:metadata:subm:userid',
            'ipaddress' => 'privacy:metadata:subm:ipaddress',
            'useragent' => 'privacy:metadata:subm:useragent',
            'userfullname' => 'privacy:metadata:subm:userfullname',
            'useremail' => 'privacy:metadata:subm:useremail',
            'userphone' => 'privacy:metadata:subm:userphone',
            'useriddisplay' => 'privacy:metadata:subm:useriddisplay',
            'beneficiarytype' => 'privacy:metadata:subm:beneficiarytype',
            'requesttype' => 'privacy:metadata:subm:requesttype',
            'requesttitle' => 'privacy:metadata:subm:requesttitle',
            'message' => 'privacy:metadata:subm:message',
            'status' => 'privacy:metadata:subm:status',
            'hasfiles' => 'privacy:metadata:subm:hasfiles',
            'timecreated' => 'privacy:metadata:subm:timecreated',
        ], 'privacy:metadata:subm:table');
        return $items;
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        $list->add_system_context();
        return $list;
    }

    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $recs = $DB->get_records('local_externalcontactform_subm', ['userid' => $userid], 'timecreated ASC');
            writer::with_context($context)->export_data(
                [get_string('pluginname', 'local_externalcontactform')],
                (object)['submissions' => array_values($recs)]
            );
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context->contextlevel === CONTEXT_SYSTEM) {
            $DB->delete_records('local_externalcontactform_subm');
        }
    }

    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        $DB->delete_records('local_externalcontactform_subm', ['userid' => $userid]);
    }
}
