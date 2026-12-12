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
 * Submit a learner's ID document photo and webcam photo for the identity check.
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
            // Base64 data:image URLs. They are checked to be images before they are used.
            'idimage' => new external_value(PARAM_RAW, 'ID document photo as a data:image URL'),
            'selfie' => new external_value(PARAM_RAW, 'Webcam photo as a data:image URL'),
        ]);
    }

    /**
     * Run the identity check and store the attempt.
     *
     * @param int $cmid Course module id.
     * @param string $idimage ID document photo.
     * @param string $selfie Webcam photo.
     * @return array
     */
    public static function execute(int $cmid, string $idimage, string $selfie): array {
        global $DB;
        $params = self::validate_parameters(
            self::execute_parameters(),
            ['cmid' => $cmid, 'idimage' => $idimage, 'selfie' => $selfie]
        );

        [$course, $cm] = get_course_and_cm_from_cmid($params['cmid'], 'verifyid');
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/verifyid:submit', $context);
        $verifyid = $DB->get_record('verifyid', ['id' => $cm->instance], '*', MUST_EXIST);

        // The check can take up to a minute: do not hold the session lock meanwhile.
        \core\session\manager::write_close();

        $attempt = attempts::submit($verifyid, $cm, $course, $context, $params['idimage'], $params['selfie']);
        return [
            'status' => $attempt->status,
            'similarity' => (float) $attempt->similarity,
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
