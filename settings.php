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
 * Verify ID settings.
 *
 * The checks run in the learner's browser with libraries bundled in this plugin, so there is no service to connect.
 *
 * @package    mod_verifyid
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig && isset($settings)) {
    $settings->add(new admin_setting_heading(
        'mod_verifyid/howitworks',
        '',
        html_writer::div(get_string('settings_howitworks', 'mod_verifyid'), 'alert alert-info')
    ));

    $settings->add(new admin_setting_heading(
        'mod_verifyid/thresholds_heading',
        get_string('thresholds_heading', 'mod_verifyid'),
        get_string('thresholds_desc', 'mod_verifyid')
    ));

    $settings->add(new admin_setting_configtext(
        'mod_verifyid/auto_approve_threshold',
        get_string('auto_approve_threshold', 'mod_verifyid'),
        get_string('auto_approve_threshold_desc', 'mod_verifyid'),
        '80',
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'mod_verifyid/review_threshold',
        get_string('review_threshold', 'mod_verifyid'),
        get_string('review_threshold_desc', 'mod_verifyid'),
        '70',
        PARAM_INT
    ));
}
