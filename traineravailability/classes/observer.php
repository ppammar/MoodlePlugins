<?php
// This file is part of Moodle - http://moodle.org/.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Event observers for local_traineravailability.
 *
 * @package   local_traineravailability
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_traineravailability;

defined('MOODLE_INTERNAL') || die();

/**
 * Observer class.
 */
class observer {

    /**
     * Handle user enrolment created event.
     *
     * @param \core\event\user_enrolment_created $event
     * @return void
     */
    public static function user_enrolment_created(\core\event\user_enrolment_created $event): void {
        manager::handle_user_enrolment_created($event);
    }

    /**
     * Handle role assigned event.
     *
     * @param \core\event\role_assigned $event
     * @return void
     */
    public static function role_assigned(\core\event\role_assigned $event): void {
        manager::handle_role_assigned($event);
    }
}

