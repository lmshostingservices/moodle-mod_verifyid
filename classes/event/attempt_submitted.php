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

namespace mod_verifyid\event;

/**
 * A learner submitted an identity check.
 *
 * @property-read array $other {
 *      Extra information about the event.
 *
 *      - string status: verified, pending or rejected.
 * }
 *
 * @package    mod_verifyid
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class attempt_submitted extends \core\event\base {
    /**
     * Init method.
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'verifyid_attempts';
    }

    /**
     * Localised event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventattemptsubmitted', 'mod_verifyid');
    }

    /**
     * Non-localised description.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '{$this->userid}' submitted identity check attempt '{$this->objectid}' " .
            "(result: {$this->other['status']}) in the AI Verify ID activity with course module id " .
            "'{$this->contextinstanceid}'.";
    }

    /**
     * Link to the event.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/mod/verifyid/view.php', ['id' => $this->contextinstanceid]);
    }

    /**
     * Validate the event data.
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['status'])) {
            throw new \coding_exception('The \'status\' value must be set in other.');
        }
    }

    /**
     * Mapping used when restoring logs.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        // Attempts hold ID photos and are never included in course backups.
        return ['db' => 'verifyid_attempts', 'restore' => self::NOT_MAPPED];
    }

    /**
     * Mapping of 'other' values used when restoring logs.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
