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
 * Version details for LinkedIn Certificate Share plugin.
 *
 * @package    local_linkedinpost
 * @copyright  2025 Shameer Puthuppalli on behalf of  NelC, Riyadh-KSA : Aug25
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'local_linkedinpost';   // Full name of the plugin (used for diagnostics).
$plugin->version   = 2025081400;             // Version (YYYYMMDDXX).
$plugin->requires  = 2024042200;             // Requires Moodle 4.4.0 or later.
$plugin->maturity  = MATURITY_BETA;          // Development stage: change to MATURITY_STABLE when fully tested.
$plugin->release   = '1.0.0';                // Human-readable version name.
