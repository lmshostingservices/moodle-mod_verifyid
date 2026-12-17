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
 * Language strings for Verify ID.
 *
 * @package    mod_verifyid
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();


$string['actions'] = 'Actions';
$string['all_submissions'] = 'All Submissions';
$string['approve'] = 'Approve';
$string['auto_approve_threshold'] = 'Auto-approve threshold';
$string['auto_approve_threshold_desc'] = 'Checks with an overall score at or above this percentage are approved automatically (default: 80). Set it above 100 to send every check to a trainer.';
$string['capture_photo'] = 'Capture Photo';
$string['check_details'] = 'Check details';
$string['check_failed_id'] = 'Your ID photo could not be checked on this device. You can still submit: a trainer will look at it.';
$string['check_noface_id'] = 'We could not find the photo of your face on this ID. Upload a clearer, straight-on photo, or submit anyway and a trainer will check it.';
$string['check_noface_selfie'] = 'We could not see your face clearly. Face the camera in good light and take the photo again.';
$string['check_ready_id'] = 'ID photo checked.';
$string['checking_id'] = 'Checking your ID photo in your browser...';
$string['checking_photo'] = 'Checking your webcam photo...';
$string['completiondetail:verified'] = 'Have your identity verified';
$string['completionverified'] = 'Student must be verified';
$string['completionverified_help'] = 'If enabled, this activity is marked complete when the student\'s identity has been verified.';
$string['document_drivers_license'] = 'Driver\'s License';
$string['document_national_id'] = 'National ID';
$string['document_passport'] = 'Passport';
$string['document_student_id'] = 'Student ID';
$string['document_type'] = 'Document Type';
$string['document_unknown'] = 'ID Document';
$string['error_already_submitted'] = 'You have already submitted an identity check for this activity. Please contact your trainer if it needs to be done again.';
$string['error_camera_access'] = 'Could not access camera. Please ensure you have granted camera permissions.';
$string['error_no_id'] = 'Please upload your ID document.';
$string['error_no_selfie'] = 'Please take a webcam photo.';
$string['error_not_in_group'] = 'You can only review learners in your own groups.';
$string['eventattemptreviewed'] = 'Identity check reviewed';
$string['eventattemptsubmitted'] = 'Identity check submitted';
$string['extracted_name'] = 'Name on ID';
$string['face_hint_camera_ready'] = 'Camera ready: put your face in the oval.';
$string['face_hint_position'] = 'Position your face in the oval';
$string['face_hint_ready'] = 'Face found. Ready to take the photo.';
$string['face_match'] = 'Face Match';
$string['id_document'] = 'ID Document';
$string['id_upload_guidance'] = 'Upload a clear, straight-on photo of your ID document. Your browser reads your name from it and compares the photo on it with your webcam photo. Nothing is sent anywhere except this Moodle site.';
$string['instructions'] = 'Custom instructions';
$string['instructions_help'] = 'Additional instructions to display to students before they verify their identity.';
$string['instructionsheader'] = 'Student Instructions';
$string['intro_steps'] = 'Complete the steps below to verify your identity.';
$string['match_excellent'] = 'Excellent match';
$string['match_good'] = 'Good match';
$string['match_partial'] = 'Partial match';
$string['match_poor'] = 'Poor match';
$string['modulename'] = 'Verify ID';
$string['modulename_help'] = 'Verify ID confirms a learner\'s identity before assessments, so you know the enrolled learner is the one doing the coursework.

Learners follow two steps on screen. Step 1: upload a photo of an ID document (passport, driver\'s licence or national ID card). Step 2: take a webcam photo, with an oval guide that shows when their face is found.

The checks are built into the plugin and run in the learner\'s own browser. They find the face on the ID and in the webcam photo and compare them, and they read the printed text on the ID to find the learner\'s Moodle name. The photos are only sent to your Moodle site, never to LMS Labs or any other company, and no credits are used.

The overall score is 60% face match and 40% name match. Checks at or above the auto-approve threshold (default 80%) are verified straight away; checks between the review threshold (default 70%) and the auto-approve threshold wait for a trainer; lower scores are rejected and the learner is asked to contact their trainer. If the checks cannot run on a learner\'s device, a trainer decides.

Trainers see the ID photo, the webcam photo, the scores, the name read from the ID and the learner\'s Moodle name side by side, and can approve or reject with a comment. Activity completion can require a verified identity.';
$string['modulenameplural'] = 'Verify IDs';
$string['name_match'] = 'Name Match';
$string['no_image'] = 'No image';
$string['no_pending'] = 'No pending verifications to review.';
$string['no_submissions'] = 'No verification submissions yet.';
$string['not_checked'] = 'Not checked';
$string['pending_reviews'] = 'Pending Reviews';
$string['pluginadministration'] = 'Verify ID administration';
$string['pluginname'] = 'Verify ID';
$string['privacy:attempt'] = 'Attempt {$a}';
$string['privacy:metadata:verifyid_attempts'] = 'Information about identity verification attempts.';
$string['privacy:metadata:verifyid_attempts:checkdetails'] = 'Details of the built-in checks: the face distance, the face and name scores, the name read from the ID and the document type.';
$string['privacy:metadata:verifyid_attempts:documenttype'] = 'The type of ID document, from the words printed on it.';
$string['privacy:metadata:verifyid_attempts:extractedname'] = 'The name read from the ID document.';
$string['privacy:metadata:verifyid_attempts:facesimilarity'] = 'How closely the webcam photo matched the photo on the ID document.';
$string['privacy:metadata:verifyid_attempts:idimage'] = 'The uploaded ID document image.';
$string['privacy:metadata:verifyid_attempts:namesimilarity'] = 'How closely the name on the ID document matched the learner\'s name.';
$string['privacy:metadata:verifyid_attempts:reviewcomment'] = 'The trainer\'s comment on the decision.';
$string['privacy:metadata:verifyid_attempts:reviewerid'] = 'The ID of the trainer who approved or rejected the attempt.';
$string['privacy:metadata:verifyid_attempts:selfie'] = 'The webcam selfie image.';
$string['privacy:metadata:verifyid_attempts:similarity'] = 'The overall score of the check.';
$string['privacy:metadata:verifyid_attempts:status'] = 'The verification status.';
$string['privacy:metadata:verifyid_attempts:timecreated'] = 'The time when the verification was submitted.';
$string['privacy:metadata:verifyid_attempts:timereviewed'] = 'The time when the trainer approved or rejected the attempt.';
$string['privacy:metadata:verifyid_attempts:userid'] = 'The ID of the user who submitted the verification.';
$string['privacy:reviews'] = 'Reviews';
$string['registered_name'] = 'Registered Name';
$string['reject'] = 'Reject';
$string['retake_photo'] = 'Retake Photo';
$string['review_comment'] = 'Review Comment';
$string['review_comment_placeholder'] = 'Optional comment for the student...';
$string['review_submissions'] = 'Review Submissions';
$string['review_threshold'] = 'Review threshold';
$string['review_threshold_desc'] = 'Checks scoring between this and the auto-approve threshold go to a trainer for review. Lower scores are rejected (default: 70).';
$string['search_student'] = 'Search student name...';
$string['selfie'] = 'Webcam photo';
$string['settings_howitworks'] = 'Verify ID checks identity with built-in checks that run in the learner\'s own browser: it finds the face on the ID and in the webcam photo, and reads the printed name on the ID. The photos are only ever sent to this Moodle site, never to LMS Labs or any other company, and no credits are used. If the checks cannot run on a learner\'s device, the check goes to a trainer instead of being decided automatically. Because the results come from the learner\'s browser, a determined learner could tamper with them: for high-stakes checks, set the auto-approve threshold above 100 so a trainer confirms every one.';
$string['similarity_score'] = 'Overall score';
$string['start_camera'] = 'Start Camera';
$string['status'] = 'Status';
$string['status_pending'] = 'Pending Review';
$string['status_pending_desc'] = 'Your verification is being reviewed. You will be notified when it is complete.';
$string['status_rejected'] = 'Rejected';
$string['status_rejected_desc'] = 'Your verification was not successful. Please contact your teacher for assistance.';
$string['status_verified'] = 'Verified';
$string['status_verified_desc'] = 'Your identity has been verified. You can now proceed with your coursework.';
$string['step1_desc'] = 'Upload a clear photo of your government-issued ID (passport, driver\'s license, or national ID card).';
$string['step1_title'] = 'Step 1: Upload ID Document';
$string['step2_desc'] = 'Position your face in the oval frame and take a photo. Make sure lighting is good and your face is clearly visible.';
$string['step2_title'] = 'Step 2: Take a webcam photo';
$string['student'] = 'Student';
$string['submit_verification'] = 'Submit for Verification';
$string['submitted'] = 'Submitted';
$string['thresholds_desc'] = 'The overall score is 60% face match and 40% name match.';
$string['thresholds_heading'] = 'Verification Thresholds';
$string['upload_click'] = 'Click to upload your ID document';
$string['upload_hint'] = 'Passport, driver\'s licence or national ID card';
$string['upload_id'] = 'Choose ID Document';
$string['verification_complete'] = 'Verification complete';
$string['verifyid:addinstance'] = 'Add a new Verify ID activity';
$string['verifyid:review'] = 'Review identity verifications';
$string['verifyid:submit'] = 'Submit identity verification';
$string['verifyid:view'] = 'View Verify ID activity';
$string['verifying'] = 'Saving your identity check...';
$string['webcam_photo'] = 'Webcam Photo';
