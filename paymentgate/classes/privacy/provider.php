<?php
namespace local_paymentgate\privacy;

defined('MOODLE_INTERNAL') || die();

use core_privacy\local\metadata\collection;
use core_privacy\local\metadata\provider;

class provider implements provider {
    public static function get_metadata(collection $items): collection {
        $items->add_database_table('local_paymentgate_tx', [
            'timecreated' => 'privacy:metadata:timecreated',
            'userid' => 'privacy:metadata:userid',
            'courseid' => 'privacy:metadata:courseid',
            'gateway' => 'privacy:metadata:gateway',
            'status' => 'privacy:metadata:status',
            'amount' => 'privacy:metadata:amount',
            'currency' => 'privacy:metadata:currency',
            'payment_method' => 'privacy:metadata:payment_method',
            'checkoutid' => 'privacy:metadata:checkoutid',
            'orderid' => 'privacy:metadata:orderid',
            'response_text' => 'privacy:metadata:response_text',
        ], 'privacy:metadata:table');

        $items->add_user_preference('local_paymentgate_paid', 'privacy:metadata:userpref_paid');
        return $items;
    }
}
