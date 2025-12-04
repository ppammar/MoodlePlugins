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
 * Initiates LinkedIn OAuth flow for local_linkedinpost.
 *
 * @package    local_linkedinpost
 * @copyright  2025 Shameer Puthuppalli on Behalf of NelC, Riyadh KSA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_login();

$courseid = optional_param('courseid', 0, PARAM_INT);
$clientid = get_config('local_linkedinpost', 'clientid');

// Require capability in course context if available.
if ($courseid) {
    require_capability('local/linkedinpost:post', context_course::instance($courseid));
}

// If Client ID not set yet, redirect to preview for better UX.
if (empty($clientid)) {
    redirect(new moodle_url('/local/linkedinpost/preview.php', ['courseid' => $courseid]));
    exit;
}

// Request only the scope required for posting to member feed.
$scope = 'openid profile email w_member_social';

// CSRF protection using Moodle sesskey.
$state = sesskey();

// Build LinkedIn OAuth params.
$params = [
    'response_type' => 'code',
    'client_id'     => $clientid,
    'redirect_uri'  => (new moodle_url('/local/linkedinpost/callback.php'))->out(false),
    'scope'         => $scope,
    'state'         => $state
];

// Persist courseid across the flow.
$_SESSION['local_linkedinpost_courseid'] = $courseid;

// Redirect to LinkedIn authorization.
redirect('https://www.linkedin.com/oauth/v2/authorization?' . http_build_query($params));
