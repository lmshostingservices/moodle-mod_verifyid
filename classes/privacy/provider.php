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
 * Privacy provider for AI Verify ID.
 *
 * @package    mod_verifyid
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_verifyid\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\local\request\transform;

/**
 * Privacy provider implementation.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string[] Every column of verifyid_attempts that holds personal data. */
    const ATTEMPT_FIELDS = ['userid', 'status', 'similarity', 'facesimilarity', 'namesimilarity', 'extractedname',
        'documenttype', 'idimage', 'selfie', 'airesponse', 'reviewerid', 'reviewcomment', 'timecreated', 'timereviewed'];

    /**
     * Get metadata about data stored by this plugin.
     *
     * @param collection $collection The metadata collection.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $fields = [];
        foreach (self::ATTEMPT_FIELDS as $field) {
            $fields[$field] = 'privacy:metadata:verifyid_attempts:' . $field;
        }
        $collection->add_database_table('verifyid_attempts', $fields, 'privacy:metadata:verifyid_attempts');

        // The photos and the learner's name are sent for the check: to LMS Labs, or to the site's own AI.
        $collection->add_external_location_link('lmslabs', [
            'idimage' => 'privacy:metadata:lmslabs:idimage',
            'selfie' => 'privacy:metadata:lmslabs:selfie',
            'fullname' => 'privacy:metadata:lmslabs:fullname',
        ], 'privacy:metadata:lmslabs');
        $collection->add_external_location_link('byok_ai', [
            'idimage' => 'privacy:metadata:lmslabs:idimage',
            'selfie' => 'privacy:metadata:lmslabs:selfie',
            'fullname' => 'privacy:metadata:lmslabs:fullname',
        ], 'privacy:metadata:byok_ai');

        return $collection;
    }

    /**
     * Get contexts that contain user data: the learner's own attempts, and attempts the user reviewed.
     *
     * @param int $userid The user ID.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {verifyid_attempts} va ON va.verifyidid = cm.instance
                 WHERE va.userid = :userid OR va.reviewerid = :reviewerid";

        $contextlist->add_from_sql($sql, [
            'contextlevel' => CONTEXT_MODULE,
            'modname' => 'verifyid',
            'userid' => $userid,
            'reviewerid' => $userid,
        ]);

        return $contextlist;
    }

    /**
     * Get users in a context.
     *
     * @param userlist $userlist The userlist.
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();

        if (!$context instanceof \context_module) {
            return;
        }

        $params = ['modname' => 'verifyid', 'cmid' => $context->instanceid];
        $from = "FROM {verifyid_attempts} va
                 JOIN {course_modules} cm ON cm.instance = va.verifyidid
                 JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                WHERE cm.id = :cmid";

        $userlist->add_from_sql('userid', "SELECT va.userid {$from}", $params);
        $userlist->add_from_sql('reviewerid', "SELECT va.reviewerid {$from} AND va.reviewerid IS NOT NULL", $params);
    }

    /**
     * Export user data: each attempt with every stored field and both photos, and the reviews the user made.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        $userid = (int) $contextlist->get_user()->id;
        $root = get_string('pluginname', 'mod_verifyid');

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_MODULE) {
                continue;
            }

            $cm = get_coursemodule_from_id('verifyid', $context->instanceid);
            if (!$cm) {
                continue;
            }
            $writer = writer::with_context($context);

            $attempts = $DB->get_records('verifyid_attempts', ['verifyidid' => $cm->instance, 'userid' => $userid], 'id');
            foreach ($attempts as $attempt) {
                $subcontext = [$root, get_string('privacy:attempt', 'mod_verifyid', $attempt->id)];
                $airesponse = json_decode((string) $attempt->airesponse);
                $data = (object) [
                    'status' => $attempt->status,
                    'similarity' => $attempt->similarity,
                    'facesimilarity' => $attempt->facesimilarity,
                    'namesimilarity' => $attempt->namesimilarity,
                    'extractedname' => $attempt->extractedname,
                    'documenttype' => $attempt->documenttype,
                    'airesponse' => $airesponse ?? $attempt->airesponse,
                    'reviewedbytrainer' => transform::yesno(!empty($attempt->reviewerid)),
                    'reviewcomment' => $attempt->reviewcomment,
                    'timecreated' => transform::datetime($attempt->timecreated),
                    'timereviewed' => $attempt->timereviewed ? transform::datetime($attempt->timereviewed) : null,
                ];
                $writer->export_data($subcontext, $data);
                foreach (['idimage' => 'id_document', 'selfie' => 'webcam_photo'] as $field => $name) {
                    $image = self::decode_image((string) $attempt->{$field});
                    if ($image !== null) {
                        $writer->export_custom_file($subcontext, $name . '.' . $image[0], $image[1]);
                    }
                }
            }

            // Decisions this user made as a trainer, without the learners' photos.
            $reviews = $DB->get_records(
                'verifyid_attempts',
                ['verifyidid' => $cm->instance, 'reviewerid' => $userid],
                'id',
                'id, status, reviewcomment, timereviewed'
            );
            if ($reviews) {
                $export = [];
                foreach ($reviews as $review) {
                    $export[] = (object) [
                        'attempt' => $review->id,
                        'decision' => $review->status,
                        'reviewcomment' => $review->reviewcomment,
                        'timereviewed' => $review->timereviewed ? transform::datetime($review->timereviewed) : null,
                    ];
                }
                $writer->export_data([$root, get_string('privacy:reviews', 'mod_verifyid')], (object) ['reviews' => $export]);
            }
        }
    }

    /**
     * Turn a data:image URL into a file extension and its bytes.
     *
     * @param string $dataurl The stored image.
     * @return array|null [extension, bytes], or null if it is not an image.
     */
    protected static function decode_image(string $dataurl): ?array {
        if (!preg_match('~^data:image/([a-z0-9.+-]+);base64,~i', $dataurl, $match)) {
            return null;
        }
        $bytes = base64_decode(substr($dataurl, strlen($match[0])), true);
        if ($bytes === false || $bytes === '') {
            return null;
        }
        $type = strtolower($match[1]);
        $extension = ['jpeg' => 'jpg', 'svg+xml' => 'svg'][$type] ?? preg_replace('~[^a-z0-9]~', '', $type);
        return [$extension, $bytes];
    }

    /**
     * Delete data for all users in a context.
     *
     * @param \context $context The context.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;

        if ($context->contextlevel != CONTEXT_MODULE) {
            return;
        }

        $cm = get_coursemodule_from_id('verifyid', $context->instanceid);
        if (!$cm) {
            return;
        }

        $DB->delete_records('verifyid_attempts', ['verifyidid' => $cm->instance]);
    }

    /**
     * Delete data for a specific user: their attempts, and their name on attempts they reviewed.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        $userid = (int) $contextlist->get_user()->id;

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_MODULE) {
                continue;
            }

            $cm = get_coursemodule_from_id('verifyid', $context->instanceid);
            if (!$cm) {
                continue;
            }
            self::delete_users((int) $cm->instance, [$userid]);
        }
    }

    /**
     * Delete data for users in a context.
     *
     * @param approved_userlist $userlist The approved userlist.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        $context = $userlist->get_context();

        if ($context->contextlevel != CONTEXT_MODULE) {
            return;
        }

        $cm = get_coursemodule_from_id('verifyid', $context->instanceid);
        if (!$cm) {
            return;
        }

        $userids = $userlist->get_userids();
        if (empty($userids)) {
            return;
        }
        self::delete_users((int) $cm->instance, $userids);
    }

    /**
     * Delete the attempts of some users in one activity, and unlink them as reviewers.
     *
     * The learner's own attempt stays when only its reviewer is deleted; the reviewer is no longer named on it.
     *
     * @param int $verifyidid Activity instance id.
     * @param int[] $userids Users.
     */
    protected static function delete_users(int $verifyidid, array $userids): void {
        global $DB;

        [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params = array_merge(['verifyidid' => $verifyidid], $inparams);

        $DB->delete_records_select('verifyid_attempts', "verifyidid = :verifyidid AND userid $insql", $params);
        $DB->set_field_select(
            'verifyid_attempts',
            'reviewerid',
            null,
            "verifyidid = :verifyidid AND reviewerid $insql",
            $params
        );
    }
}
