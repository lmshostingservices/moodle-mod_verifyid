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
 * Verify ID review page for trainers.
 *
 * Lists only the learners the trainer may see under the activity's group mode.
 *
 * @package    mod_verifyid
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT);
$showpending = optional_param('pending', 1, PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'verifyid');
$verifyid = $DB->get_record('verifyid', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/verifyid:review', $context);

$url = new moodle_url('/mod/verifyid/review.php', ['id' => $id, 'pending' => $showpending]);
$PAGE->set_url($url);
$PAGE->set_title(format_string($verifyid->name) . ' - ' . get_string('review_submissions', 'mod_verifyid'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->navbar->add(get_string('review_submissions', 'mod_verifyid'));
$PAGE->requires->js_call_amd('mod_verifyid/review', 'init', [(int) $cm->id]);

// The group menu also sets the active group that the list below is limited to.
$groupselector = groups_print_activity_menu($cm, $url, true);

$attempts = \mod_verifyid\local\attempts::visible($verifyid, $cm, $context, (bool) $showpending);
$pendingcount = \mod_verifyid\local\attempts::pending_count($verifyid, $cm, $context);

$format = function ($value): string {
    return $value === null || $value === '' ? '' : format_float((float) $value, 2);
};
$items = [];
foreach ($attempts as $attempt) {
    $fullname = fullname($attempt);
    $items[] = [
        'id' => (int) $attempt->id,
        'fullname' => $fullname,
        'searchname' => core_text::strtolower($fullname),
        'status' => clean_param($attempt->status, PARAM_ALPHA),
        'statuslabel' => get_string('status_' . clean_param($attempt->status, PARAM_ALPHA), 'mod_verifyid'),
        'hassimilarity' => !empty($attempt->similarity),
        'similarity' => $format($attempt->similarity),
        'facesimilarity' => $format($attempt->facesimilarity),
        'namesimilarity' => $format($attempt->namesimilarity),
        'extractedname' => (string) $attempt->extractedname,
        'documenttype' => $attempt->documenttype !== null && $attempt->documenttype !== '' &&
            get_string_manager()->string_exists('document_' . $attempt->documenttype, 'mod_verifyid')
            ? get_string('document_' . $attempt->documenttype, 'mod_verifyid') : (string) $attempt->documenttype,
        'facenotchecked' => $attempt->facesimilarity === null,
        // Only image data URLs are shown; anything else is left out.
        'idimage' => strpos((string) $attempt->idimage, 'data:image/') === 0 ? $attempt->idimage : '',
        'selfie' => strpos((string) $attempt->selfie, 'data:image/') === 0 ? $attempt->selfie : '',
        'submitted' => userdate($attempt->timecreated),
        'ispending' => $attempt->status === 'pending',
        'reviewcomment' => (string) $attempt->reviewcomment,
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_verifyid/review', [
    'groupselector' => $groupselector,
    'pendingurl' => (new moodle_url('/mod/verifyid/review.php', ['id' => $id, 'pending' => 1]))->out(false),
    'allurl' => (new moodle_url('/mod/verifyid/review.php', ['id' => $id, 'pending' => 0]))->out(false),
    'showpending' => (bool) $showpending,
    'pendingcount' => $pendingcount,
    'hasattempts' => !empty($items),
    'attempts' => $items,
]);
echo $OUTPUT->footer();
