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

namespace mod_verifyid\local;

use context_module;
use moodle_exception;
use stdClass;

/**
 * Identity check attempts: submitting, reviewing and listing them with group rules applied.
 *
 * @package    mod_verifyid
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class attempts {
    /**
     * The group a reviewer is looking at, and whether they are limited to their own groups.
     *
     * Returns null when the reviewer may only see separate groups and belongs to none of them.
     *
     * @param \cm_info|stdClass $cm Course module.
     * @param context_module $context Module context.
     * @return int|null Group id to filter by (0 = everyone), or null for nobody.
     */
    public static function current_group($cm, context_module $context): ?int {
        $groupmode = groups_get_activity_groupmode($cm);
        $group = (int) groups_get_activity_group($cm, true);
        if ($groupmode == SEPARATEGROUPS && !has_capability('moodle/site:accessallgroups', $context) && !$group) {
            return null;
        }
        return $group;
    }

    /**
     * Whether the current user may see and decide on a learner's attempt, given the activity's group mode.
     *
     * @param \cm_info|stdClass $cm Course module.
     * @param context_module $context Module context.
     * @param int $userid The learner.
     * @return bool
     */
    public static function can_review_user($cm, context_module $context, int $userid): bool {
        global $USER;
        if (groups_get_activity_groupmode($cm) != SEPARATEGROUPS || has_capability('moodle/site:accessallgroups', $context)) {
            return true;
        }
        $mine = groups_get_all_groups($cm->course, $USER->id, $cm->groupingid, 'g.id');
        foreach ($mine as $group) {
            if (groups_is_member($group->id, $userid)) {
                return true;
            }
        }
        return false;
    }

    /**
     * SQL that limits attempts (alias va) to the learners of a group.
     *
     * @param int $group Group id, 0 for no filter.
     * @return array [sql fragment starting with AND, params]
     */
    private static function group_sql(int $group): array {
        if (!$group) {
            return ['', []];
        }
        return [' AND va.userid IN (SELECT gm.userid FROM {groups_members} gm WHERE gm.groupid = :groupid)',
            ['groupid' => $group]];
    }

    /**
     * The attempts a reviewer may see, newest first, with the learner's name fields.
     *
     * @param stdClass $verifyid Activity instance.
     * @param \cm_info|stdClass $cm Course module.
     * @param context_module $context Module context.
     * @param bool $pendingonly Only attempts waiting for review.
     * @return stdClass[]
     */
    public static function visible(stdClass $verifyid, $cm, context_module $context, bool $pendingonly): array {
        global $DB;
        $group = self::current_group($cm, $context);
        if ($group === null) {
            return [];
        }
        [$groupsql, $params] = self::group_sql($group);
        $params['verifyidid'] = $verifyid->id;
        $statussql = '';
        if ($pendingonly) {
            $statussql = ' AND va.status = :status';
            $params['status'] = 'pending';
        }
        $userfields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $sql = "SELECT va.*, {$userfields}
                  FROM {verifyid_attempts} va
                  JOIN {user} u ON u.id = va.userid
                 WHERE va.verifyidid = :verifyidid{$statussql}{$groupsql}
              ORDER BY va.timecreated DESC, va.id DESC";
        return array_values($DB->get_records_sql($sql, $params));
    }

    /**
     * How many attempts wait for review among the learners the reviewer may see.
     *
     * @param stdClass $verifyid Activity instance.
     * @param \cm_info|stdClass $cm Course module.
     * @param context_module $context Module context.
     * @return int
     */
    public static function pending_count(stdClass $verifyid, $cm, context_module $context): int {
        global $DB;
        $group = self::current_group($cm, $context);
        if ($group === null) {
            return 0;
        }
        [$groupsql, $params] = self::group_sql($group);
        $params['verifyidid'] = $verifyid->id;
        $params['status'] = 'pending';
        return $DB->count_records_sql("SELECT COUNT(1)
                                         FROM {verifyid_attempts} va
                                        WHERE va.verifyidid = :verifyidid AND va.status = :status{$groupsql}", $params);
    }

    /**
     * Score the identity check for the current user and store the attempt.
     *
     * The face descriptions and the text on the ID come from the built-in checks in the learner's browser.
     *
     * @param stdClass $verifyid Activity instance.
     * @param \cm_info|stdClass $cm Course module.
     * @param stdClass $course Course.
     * @param context_module $context Module context.
     * @param string $idimage The ID document photo as a data:image URL.
     * @param string $selfie The webcam photo as a data:image URL.
     * @param string $iddescriptor Face description of the ID photo ('noface', or '' when the check could not run).
     * @param string $selfiedescriptor Face description of the webcam photo ('noface', or '').
     * @param string $idtext Text read from the ID photo ('' when it could not be read).
     * @return stdClass The stored attempt.
     */
    public static function submit(
        stdClass $verifyid,
        $cm,
        stdClass $course,
        context_module $context,
        string $idimage,
        string $selfie,
        string $iddescriptor = '',
        string $selfiedescriptor = '',
        string $idtext = ''
    ): stdClass {
        global $DB, $USER;

        if ($DB->record_exists('verifyid_attempts', ['verifyidid' => $verifyid->id, 'userid' => $USER->id])) {
            throw new moodle_exception('error_already_submitted', 'mod_verifyid');
        }
        if ($idimage === '' || strpos($idimage, 'data:image') !== 0) {
            throw new moodle_exception('error_no_id', 'mod_verifyid');
        }
        if ($selfie === '' || strpos($selfie, 'data:image') !== 0) {
            throw new moodle_exception('error_no_selfie', 'mod_verifyid');
        }

        $autoapprove = (int) get_config('mod_verifyid', 'auto_approve_threshold') ?: 80;
        $reviewthreshold = (int) get_config('mod_verifyid', 'review_threshold') ?: 70;
        $result = checks::score(
            $iddescriptor,
            $selfiedescriptor,
            $idtext,
            (string) $USER->firstname,
            (string) $USER->lastname,
            $autoapprove,
            $reviewthreshold
        );
        $status = $result['status'];

        $attempt = new stdClass();
        $attempt->verifyidid = $verifyid->id;
        $attempt->userid = $USER->id;
        $attempt->status = $status;
        $attempt->similarity = $result['similarity'];
        $attempt->facesimilarity = $result['facesimilarity'];
        $attempt->namesimilarity = $result['namesimilarity'];
        $attempt->extractedname = $result['extractedname'];
        $attempt->documenttype = $result['documenttype'];
        $attempt->idimage = $idimage;
        $attempt->selfie = $selfie;
        $attempt->checkdetails = json_encode($result['details']);
        $attempt->timecreated = time();
        $attempt->id = $DB->insert_record('verifyid_attempts', $attempt);

        \mod_verifyid\event\attempt_submitted::create([
            'objectid' => $attempt->id,
            'context' => $context,
            'other' => ['status' => $status],
        ])->trigger();

        if ($status === 'verified') {
            $completion = new \completion_info($course);
            if ($completion->is_enabled($cm)) {
                $completion->update_state($cm, COMPLETION_COMPLETE, $USER->id);
            }
        }
        return $attempt;
    }

    /**
     * Approve or reject an attempt as the current user.
     *
     * @param stdClass $verifyid Activity instance.
     * @param \cm_info|stdClass $cm Course module.
     * @param stdClass $course Course.
     * @param context_module $context Module context.
     * @param int $attemptid The attempt.
     * @param bool $approve True to approve, false to reject.
     * @param string $comment Optional comment for the learner.
     * @return stdClass The updated attempt.
     */
    public static function review(
        stdClass $verifyid,
        $cm,
        stdClass $course,
        context_module $context,
        int $attemptid,
        bool $approve,
        string $comment = ''
    ): stdClass {
        global $DB, $USER;

        $attempt = $DB->get_record('verifyid_attempts', ['id' => $attemptid, 'verifyidid' => $verifyid->id], '*', MUST_EXIST);
        if (!self::can_review_user($cm, $context, (int) $attempt->userid)) {
            throw new moodle_exception('error_not_in_group', 'mod_verifyid');
        }

        $attempt->status = $approve ? 'verified' : 'rejected';
        $attempt->reviewerid = $USER->id;
        $attempt->reviewcomment = $comment;
        $attempt->timereviewed = time();
        $DB->update_record('verifyid_attempts', $attempt);

        \mod_verifyid\event\attempt_reviewed::create([
            'objectid' => $attempt->id,
            'context' => $context,
            'relateduserid' => $attempt->userid,
            'other' => ['status' => $attempt->status],
        ])->trigger();

        // Re-check completion either way: approving completes the activity, and rejecting an
        // attempt that was approved earlier takes the completion away again.
        $completion = new \completion_info($course);
        if ($completion->is_enabled($cm)) {
            $completion->update_state($cm, COMPLETION_UNKNOWN, $attempt->userid);
        }
        return $attempt;
    }
}
