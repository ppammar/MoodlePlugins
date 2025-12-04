<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade steps for local_csat_report.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_csat_report_upgrade(int $oldversion): bool {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 20250830104) {
        // Ensure local_csat_dimmap exists.
        if (!$dbman->table_exists('local_csat_dimmap')) {
            $table = new xmldb_table('local_csat_dimmap');
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('source', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL);
            $table->add_field('questionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('dimensionid', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL);
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('uq', XMLDB_KEY_UNIQUE, ['courseid','source','questionid']);
            $table->add_index('course_idx', XMLDB_INDEX_NOTUNIQUE, ['courseid']);

            $dbman->create_table($table);
        }

        // If old local_csat_map exists, drop it.
        if ($dbman->table_exists('local_csat_map')) {
            $dbman->drop_table(new xmldb_table('local_csat_map'));
        }

        upgrade_plugin_savepoint(true, 20250830104, 'local', 'csat_report');
    }

    return true;
}
