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
 * LinkedIn OAuth callback handler for local_linkedinpost.
 *
 * @package    local_linkedinpost
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_login();
require_once($CFG->libdir . '/filelib.php'); // For \curl.

global $DB, $USER, $CFG, $OUTPUT;

// 1) Handle OAuth error responses from LinkedIn.
$err   = optional_param('error', null, PARAM_RAW);
$desc  = optional_param('error_description', '', PARAM_RAW);
$state = optional_param('state', '', PARAM_RAW);

if ($err) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(
        "LinkedIn OAuth error: {$err}" . ($desc ? " — {$desc}" : ''),
        \core\output\notification::NOTIFY_ERROR
    );
    echo $OUTPUT->footer();
    exit;
}

// 2) CSRF protection: validate state.
if (!confirm_sesskey($state)) {
    throw new moodle_exception('invalidsesskey');
}

// 3) Read authorization code.
$code = required_param('code', PARAM_RAW);

// 4) App credentials and redirect URI must match exactly what’s in LinkedIn app.
$clientid     = (string) get_config('local_linkedinpost', 'clientid');
$clientsecret = (string) get_config('local_linkedinpost', 'clientsecret');
$redirecturi  = (new moodle_url('/local/linkedinpost/callback.php'))->out(false);

if ($clientid === '' || $clientsecret === '') {
    throw new moodle_exception('LinkedIn app not configured (missing Client ID/Secret)');
}

// 5) Build form-encoded body (NOT JSON).
$postfields = [
    'grant_type'    => 'authorization_code',
    'code'          => $code,
    'redirect_uri'  => $redirecturi,
    'client_id'     => $clientid,
    'client_secret' => $clientsecret
];

// 6) Send as application/x-www-form-urlencoded.
$curl = new \curl();
$curl->setHeader('Content-Type: application/x-www-form-urlencoded');
$response = $curl->post(
    'https://www.linkedin.com/oauth/v2/accessToken',
    http_build_query($postfields, '', '&', PHP_QUERY_RFC3986)
);

// 7) Parse response and store token.
$data = json_decode($response, true);
if (empty($data['access_token'])) {
    debugging('LinkedIn token exchange failed: ' . $response, DEBUG_DEVELOPER);
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('autherror', 'local_linkedinpost'), \core\output\notification::NOTIFY_ERROR);
    echo $OUTPUT->footer();
    exit;
}

$record = (object)[
    'userid'      => $USER->id,
    'accesstoken' => $data['access_token'],
    'expires'     => time() + (int)($data['expires_in'] ?? 0),
    'timecreated' => time()
];

// Delete old token and insert new.
$DB->delete_records('linkedinpost_tokens', ['userid' => $USER->id]);
$DB->insert_record('linkedinpost_tokens', $record);

// 8) Continue to post; recover courseid from session or query.
$courseid = optional_param('courseid', 0, PARAM_INT);
if (!$courseid && !empty($_SESSION['local_linkedinpost_courseid'])) {
    $courseid = (int)$_SESSION['local_linkedinpost_courseid'];
}

// Ensure capability before proceeding to post.
if ($courseid) {
    require_capability('local/linkedinpost:post', context_course::instance($courseid));
}

redirect(new moodle_url('/local/linkedinpost/post.php', ['courseid' => $courseid]));
