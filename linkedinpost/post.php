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
 * Post for local_linkedinpost.
 *
 * @package    local_linkedinpost
 * @copyright  2025 Shameer Puthuppalli on behalf of  NelC, Riyadh-KSA : Aug25
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
require_once(__DIR__ . '/../../config.php');
require_login();
require_once($CFG->libdir . '/filelib.php'); // For \curl.

use local_linkedinpost\configloader;

global $DB, $USER, $COURSE, $CFG, $OUTPUT, $PAGE;

$PAGE->set_url(new moodle_url('/local/linkedinpost/post.php'));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('report');

// Resolve course ID.
$courseid = optional_param('courseid', 0, PARAM_INT);
if (!$courseid && !empty($COURSE->id)) {
    $courseid = (int)$COURSE->id;
} elseif (!$courseid && !empty($_SESSION['local_linkedinpost_courseid'])) {
    $courseid = (int)$_SESSION['local_linkedinpost_courseid'];
}
if (!$courseid) {
    print_error('nocourseid', 'error');
}

// Require capability in course context.
require_capability('local/linkedinpost:post', context_course::instance($courseid));

// Ensure token exists and is valid.
$tokenrec = $DB->get_record('linkedinpost_tokens', ['userid' => $USER->id], '*', IGNORE_MISSING);
if (!$tokenrec || (int)$tokenrec->expires <= time()) {
    $DB->delete_records('linkedinpost_tokens', ['userid' => $USER->id]);
    redirect(new moodle_url('/local/linkedinpost/oauth.php', ['courseid' => $courseid]));
}
$token = $tokenrec->accesstoken;

// Fetch LinkedIn member ID via OpenID Connect userinfo (requires 'openid' scope).
$userinfo = linkedin_get('https://api.linkedin.com/v2/userinfo', $token);
$memberid = $userinfo['sub'] ?? null;
if (empty($memberid)) {
    echo $OUTPUT->header();
    echo html_writer::tag('h4', 'LinkedIn userinfo failed (need openid scope)');
    echo html_writer::div('<pre>' . s(json_encode($userinfo)) . '</pre>', 'alert alert-warning');
    echo $OUTPUT->footer();
    exit;
}
$authorurn = 'urn:li:person:' . $memberid; // Use 'person' URN.

// Build message and image path.
$course = $DB->get_record('course', ['id' => $courseid], 'id, fullname', MUST_EXIST);
$lang = current_language();
$message   = configloader::get_message($courseid, $lang, format_string($course->fullname), configloader::get_brandname());
$imagepath = configloader::get_image_abspath($courseid, $lang);
if (!file_exists($imagepath) || !is_readable($imagepath)) {
    echo $OUTPUT->header();
    echo html_writer::tag('h4', 'Image file not found or unreadable');
    echo html_writer::div('Path: ' . s($imagepath), 'alert alert-danger');
    echo $OUTPUT->footer();
    exit;
}

// Step 1: Register upload to get asset + upload URL.
$register = [
    'registerUploadRequest' => [
        'owner' => $authorurn,
        'recipes' => ['urn:li:digitalmediaRecipe:feedshare-image'],
        'serviceRelationships' => [[
            'identifier' => 'urn:li:userGeneratedContent',
            'relationshipType' => 'OWNER'
        ]]
    ]
];
$regres = linkedin_post_json('https://api.linkedin.com/v2/assets?action=registerUpload', $token, $register);
if ($regres['status'] < 200 || $regres['status'] >= 300) {
    echo $OUTPUT->header();
    echo html_writer::tag('h4', 'LinkedIn register upload failed');
    echo html_writer::div('HTTP Status: ' . $regres['status'], 'alert alert-danger');
    echo html_writer::div('<pre>' . s($regres['raw']) . '</pre>', 'alert alert-warning');
    echo $OUTPUT->footer();
    exit;
}

$uploadurl = $regres['json']['value']['uploadMechanism']['com.linkedin.digitalmedia.uploading.MediaUploadHttpRequest']['uploadUrl'] ?? null;
$asseturn  = $regres['json']['value']['asset'] ?? null;
if (empty($uploadurl) || empty($asseturn)) {
    echo $OUTPUT->header();
    echo html_writer::tag('h4', 'LinkedIn register upload missing upload URL or asset');
    echo html_writer::div('<pre>' . s($regres['raw']) . '</pre>', 'alert alert-warning');
    echo $OUTPUT->footer();
    exit;
}

// Step 2: Upload the image binary via PUT.
$up = linkedin_put_binary($uploadurl, $token, $imagepath);
if ($up['status'] < 200 || $up['status'] >= 300) {
    echo $OUTPUT->header();
    echo html_writer::tag('h4', 'LinkedIn image upload failed');
    echo html_writer::div('HTTP Status: ' . $up['status'], 'alert alert-danger');
    echo html_writer::div('<pre>' . s($up['raw']) . '</pre>', 'alert alert-warning');
    echo $OUTPUT->footer();
    exit;
}

// Step 3: Create the post referencing the uploaded asset.
$payload = [
    'author' => $authorurn,
    'lifecycleState' => 'PUBLISHED',
    'specificContent' => [
        'com.linkedin.ugc.ShareContent' => [
            'shareCommentary' => ['text' => $message],
            'shareMediaCategory' => 'IMAGE',
            'media' => [[
                'status' => 'READY',
                'description' => ['text' => $message],
                'media' => $asseturn,
                'title' => ['text' => 'Certificate']
            ]]
        ]
    ],
    'visibility' => [
        'com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC'
    ]
];
$postres = linkedin_post_json('https://api.linkedin.com/v2/ugcPosts', $token, $payload);

echo $OUTPUT->header();
if (!empty($postres['json']['id'])) {
    $urn = $postres['json']['id']; // e.g., urn:li:share:... or urn:li:ugcPost:...
    // Build the public URL: https://www.linkedin.com/feed/update/{URN}
    $posturl = 'https://www.linkedin.com/feed/update/' . rawurlencode($urn);

    echo $OUTPUT->notification(get_string('successpost', 'local_linkedinpost'), 'notifysuccess');
    echo html_writer::div(
        html_writer::link($posturl, get_string('viewonlinkedin', 'local_linkedinpost', $urn), [
            'target' => '_blank',
            'rel' => 'noopener'
        ]),
        'alert alert-success mt-3'
    );

    // Back to course page link
    $courseurl = new moodle_url('/course/view.php', ['id' => $courseid]);
    echo html_writer::div(
        html_writer::link($courseurl, get_string('backtocourse', 'local_linkedinpost')),
        'alert alert-secondary mt-2'
    );    

} else {
    echo html_writer::tag('h4', 'LinkedIn post creation failed');
    echo html_writer::div('HTTP Status: ' . $postres['status'], 'alert alert-danger');
    echo html_writer::div('<pre>' . s($postres['raw']) . '</pre>', 'alert alert-warning');
}
echo $OUTPUT->footer();

/**
 * POST JSON to LinkedIn API.
 */
function linkedin_post_json(string $url, string $token, array $body): array {
    $json = json_encode($body, JSON_UNESCAPED_UNICODE);
    $curl = new \curl();
    $curl->setHeader('Authorization: Bearer ' . $token);
    $curl->setHeader('Content-Type: application/json');
    $curl->setHeader('X-Restli-Protocol-Version: 2.0.0');
    $raw = $curl->post($url, $json);
    $info = $curl->get_info();
    $status = isset($info['http_code']) ? (int)$info['http_code'] : 0;
    $decoded = json_decode($raw, true);
    return ['status' => $status, 'json' => (is_array($decoded) ? $decoded : []), 'raw' => $raw];
}

/**
 * PUT binary to LinkedIn upload URL.
 */
function linkedin_put_binary(string $url, string $token, string $filepath): array {
    if (!file_exists($filepath)) {
        return ['status' => 0, 'raw' => 'File not found: ' . $filepath];
    }
    $curl = new \curl();
    $curl->setHeader('Authorization: Bearer ' . $token);
    $curl->setHeader('Content-Type: application/octet-stream');
    $raw = $curl->put($url, file_get_contents($filepath));
    $info = $curl->get_info();
    $status = isset($info['http_code']) ? (int)$info['http_code'] : 0;
    return ['status' => $status, 'raw' => $raw];
}

/**
 * GET helper with bearer token.
 */
function linkedin_get(string $url, string $token): array {
    $curl = new \curl();
    $curl->setHeader('Authorization: Bearer ' . $token);
    $curl->setHeader('X-Restli-Protocol-Version: 2.0.0');
    $raw = $curl->get($url);
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}
