<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Admin settings for local_linkedinpost.
 *
 * @package    local_linkedinpost
 * @copyright  2025 Shameer Puthuppalli on behalf of  NelC, Riyadh-KSA : Aug25
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage(
        'local_linkedinpost',
        get_string('pluginname', 'local_linkedinpost')
    );

    // LinkedIn Client ID.
    $settings->add(new admin_setting_configtext(
        'local_linkedinpost/clientid',
        get_string('clientid', 'local_linkedinpost'),
        get_string('clientid_desc', 'local_linkedinpost'),
        '',
        PARAM_ALPHANUMEXT // Only alphanumeric + underscores/dashes.
    ));

    // LinkedIn Client Secret.
    $settings->add(new admin_setting_configtext(
        'local_linkedinpost/clientsecret',
        get_string('clientsecret', 'local_linkedinpost'),
        get_string('clientsecret_desc', 'local_linkedinpost'),
        '',
        PARAM_RAW_TRIMMED // Allow special chars but trim whitespace.
    ));

    // Brand Name.
    $settings->add(new admin_setting_configtext(
        'local_linkedinpost/brandname',
        get_string('brandname', 'local_linkedinpost'),
        get_string('brandname_desc', 'local_linkedinpost'),
        '',
        PARAM_TEXT // Clean plain text.
    ));

    $ADMIN->add('localplugins', $settings);
}
