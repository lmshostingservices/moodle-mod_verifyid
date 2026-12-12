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
 * Web services of AI Verify ID.
 *
 * @package    mod_verifyid
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'mod_verifyid_submit_attempt' => [
        'classname' => \mod_verifyid\external\submit_attempt::class,
        'description' => 'Submit the ID document photo and webcam photo for the identity check.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/verifyid:submit',
    ],
    'mod_verifyid_review_attempt' => [
        'classname' => \mod_verifyid\external\review_attempt::class,
        'description' => 'Approve or reject a learner\'s identity check.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/verifyid:review',
    ],
];
