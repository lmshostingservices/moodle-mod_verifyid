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

namespace mod_verifyid\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use mod_verifyid\local\attempts;

/**
 * Submit a learner's ID document photo, webcam photo and the results of the built-in checks in their browser.
 *
 * @package    mod_verifyid
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class submit_attempt extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id'),
            'idimage' => new external_value(PARAM_RAW, 'ID photo data URL'), // Pipeline-ignore: PARAM_RAW base64 image, checked.
            'selfie' => new external_value(PARAM_RAW, 'Webcam photo data URL'), // Pipeline-ignore: PARAM_RAW base64 image, checked.
            'iddescriptor' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW JSON face numbers, checked by checks::clean_descriptor.
                'Face description of the ID photo',
                VALUE_DEFAULT,
                ''
            ),
            'selfiedescriptor' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW JSON face numbers, checked by checks::clean_descriptor.
                'Face description of the webcam photo',
                VALUE_DEFAULT,
                ''
            ),
            'idtext' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW ID text has < fillers; only A-Z words are kept, never shown.
                'Text read from the ID photo',
                VALUE_DEFAULT,
                ''
            ),
        ]);
    }

    /**
     * Score the identity check and store the attempt.
     *
     * @param int $cmid Course module id.
     * @param string $idimage ID document photo.
     * @param string $selfie Webcam photo.
     * @param string $iddescriptor Face description of the ID photo, made in the learner's browser.
     * @param string $selfiedescriptor Face description of the webcam photo, made in the learner's browser.
     * @param string $idtext Text read from the ID photo in the learner's browser.
     * @return array
     */
    public static function execute(
        int $cmid,
        string $idimage,
        string $selfie,
        string $iddescriptor = '',
        string $selfiedescriptor = '',
        string $idtext = ''
    ): array {
        global $DB;
        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'idimage' => $idimage,
            'selfie' => $selfie,
            'iddescriptor' => $iddescriptor,
            'selfiedescriptor' => $selfiedescriptor,
            'idtext' => $idtext,
        ]);

        [$course, $cm] = get_course_and_cm_from_cmid($params['cmid'], 'verifyid');
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/verifyid:submit', $context);
        $verifyid = $DB->get_record('verifyid', ['id' => $cm->instance], '*', MUST_EXIST);

        $attempt = attempts::submit(
            $verifyid,
            $cm,
            $course,
            $context,
            $params['idimage'],
            $params['selfie'],
            $params['iddescriptor'],
            $params['selfiedescriptor'],
            $params['idtext']
        );
        return [
            'status' => $attempt->status,
            'similarity' => (float) ($attempt->similarity ?? 0),
            'message' => get_string('status_' . $attempt->status . '_desc', 'mod_verifyid'),
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'status' => new external_value(PARAM_ALPHA, 'verified, pending or rejected'),
            'similarity' => new external_value(PARAM_FLOAT, 'Overall similarity score 0-100'),
            'message' => new external_value(PARAM_TEXT, 'What the result means for the learner'),
        ]);
    }
}
