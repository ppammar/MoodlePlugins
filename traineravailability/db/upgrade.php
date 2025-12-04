<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_local_traineravailability_upgrade(int $oldversion): bool {
    global $DB;

    $dbman = $DB->get_manager();

    // Future upgrades go here.

    return true;
}
