<?php
defined('MOODLE_INTERNAL') || die();
/*
function xmldb_local_paymentgate_upgrade($oldversion) {
    global $DB;

    // Future upgrade steps go here.
    if ($oldversion < 2025090500) {
        upgrade_plugin_savepoint(true, 2025090500, 'local', 'paymentgate');
    }

    return true;
}
 */
function xmldb_local_paymentgate_upgrade(int $oldversion): bool {
    global $DB;

    $dbman = $DB->get_manager();

    // === 2025090800: add field webhook_response to local_paymentgate_tx. ===
    if ($oldversion < 2025090800) {
        $table = new xmldb_table('local_paymentgate_tx');
        $field = new xmldb_field('webhook_response', XMLDB_TYPE_TEXT, null, null, null, null, null, 'response_text');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Savepoint.
        upgrade_plugin_savepoint(true, 2025090800, 'local', 'paymentgate');
    }

    return true;
}
