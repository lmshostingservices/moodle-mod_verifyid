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

#[\PHPUnit\Framework\Attributes\CoversClass(attempts::class)]
/**
 * Group rules and reviewing for Verify ID attempts.
 *
 * @package    mod_verifyid
 * @category   test
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_verifyid\local\attempts
 */
final class attempts_test extends \advanced_testcase {
    /**
     * Two groups with one learner each, a teacher in group A only, attempts pending for both learners.
     *
     * @param int $groupmode Activity group mode.
     * @return array
     */
    private function setup_groups(int $groupmode): array {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 1]);
        $instance = $gen->create_module('verifyid', ['course' => $course->id], ['groupmode' => $groupmode]);
        [$course, $cm] = get_course_and_cm_from_cmid($instance->cmid, 'verifyid');
        $groupa = $gen->create_group(['courseid' => $course->id]);
        $groupb = $gen->create_group(['courseid' => $course->id]);
        $alice = $gen->create_and_enrol($course, 'student');
        $bob = $gen->create_and_enrol($course, 'student');
        $teacher = $gen->create_and_enrol($course, 'teacher');
        $gen->create_group_member(['groupid' => $groupa->id, 'userid' => $alice->id]);
        $gen->create_group_member(['groupid' => $groupb->id, 'userid' => $bob->id]);
        $gen->create_group_member(['groupid' => $groupa->id, 'userid' => $teacher->id]);
        $vgen = $gen->get_plugin_generator('mod_verifyid');
        $aliceattempt = $vgen->create_attempt(['verifyidid' => $instance->id, 'userid' => $alice->id]);
        $bobattempt = $vgen->create_attempt(['verifyidid' => $instance->id, 'userid' => $bob->id]);
        $verifyid = $GLOBALS['DB']->get_record('verifyid', ['id' => $instance->id]);
        return [$course, $cm, \context_module::instance($cm->id), $verifyid, $teacher, $aliceattempt, $bobattempt];
    }

    /**
     * In separate groups a non-editing teacher sees, counts and decides only on their own group.
     */
    public function test_separate_groups_limit_the_teacher(): void {
        [$course, $cm, $context, $verifyid, $teacher, $aliceattempt, $bobattempt] = $this->setup_groups(SEPARATEGROUPS);
        $this->setUser($teacher);

        $visible = attempts::visible($verifyid, $cm, $context, true);
        $this->assertEquals([$aliceattempt->id], array_column($visible, 'id'));
        $this->assertEquals(1, attempts::pending_count($verifyid, $cm, $context));
        $this->assertTrue(attempts::can_review_user($cm, $context, (int) $aliceattempt->userid));
        $this->assertFalse(attempts::can_review_user($cm, $context, (int) $bobattempt->userid));

        $sink = $this->redirectEvents();
        $reviewed = attempts::review($verifyid, $cm, $course, $context, (int) $aliceattempt->id, true, 'ok');
        $this->assertEquals('verified', $reviewed->status);
        $events = $sink->get_events();
        $this->assertInstanceOf(\mod_verifyid\event\attempt_reviewed::class, end($events));

        $this->expectException(\moodle_exception::class);
        attempts::review($verifyid, $cm, $course, $context, (int) $bobattempt->id, true);
    }

    /**
     * Without groups, or with access to all groups, everyone is listed.
     */
    public function test_no_groups_and_accessallgroups(): void {
        [$course, $cm, $context, $verifyid, $teacher] = $this->setup_groups(NOGROUPS);
        $this->setUser($teacher);
        $this->assertCount(2, attempts::visible($verifyid, $cm, $context, false));

        $this->setAdminUser();
        $this->assertEquals(2, attempts::pending_count($verifyid, $cm, $context));
    }

    /**
     * A second submission is refused with a real message.
     */
    public function test_second_submission_is_refused(): void {
        [$course, $cm, $context, $verifyid] = $this->setup_groups(NOGROUPS);
        $learner = \core_user::get_user($GLOBALS['DB']->get_field('verifyid_attempts', 'userid', [], IGNORE_MULTIPLE));
        $this->setUser($learner);
        try {
            attempts::submit($verifyid, $cm, $course, $context, 'data:image/png;base64,AA==', 'data:image/png;base64,AA==');
            $this->fail('A second attempt was accepted');
        } catch (\moodle_exception $e) {
            $this->assertEquals('error_already_submitted', $e->errorcode);
            $this->assertStringNotContainsString('[[', $e->getMessage());
        }
    }

    /**
     * A check is scored on this site from the browser's results, and nothing is sent elsewhere.
     */
    public function test_submit_scores_on_this_site(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 1]);
        $instance = $gen->create_module('verifyid', ['course' => $course->id]);
        [$course, $cm] = get_course_and_cm_from_cmid($instance->cmid, 'verifyid');
        $learner = $gen->create_and_enrol($course, 'student', ['firstname' => 'Sam', 'lastname' => 'Learner']);
        $this->setUser($learner);
        $verifyid = $GLOBALS['DB']->get_record('verifyid', ['id' => $instance->id]);
        $face = json_encode(array_fill(0, 128, 0.05));
        $sink = $this->redirectEvents();
        $attempt = attempts::submit(
            $verifyid,
            $cm,
            $course,
            \context_module::instance($cm->id),
            'data:image/png;base64,AA==',
            'data:image/png;base64,AA==',
            $face,
            $face,
            "PASSPORT\nLEARNER\nSAM"
        );
        $this->assertEquals('verified', $attempt->status);
        $this->assertEquals('passport', $attempt->documenttype);
        $this->assertEquals('SAM LEARNER', $attempt->extractedname);
        $stored = $GLOBALS['DB']->get_record('verifyid_attempts', ['id' => $attempt->id]);
        $this->assertEquals(100, (float) $stored->similarity);
        $this->assertEquals(0.0, json_decode($stored->checkdetails)->facedistance);
        $events = $sink->get_events();
        $this->assertInstanceOf(\mod_verifyid\event\attempt_submitted::class, $events[0]);
    }

    /**
     * Viewing the activity logs the standard viewed event.
     */
    public function test_view_event(): void {
        global $CFG;
        [$course, $cm, $context, $verifyid] = $this->setup_groups(NOGROUPS);
        require_once($CFG->dirroot . '/mod/verifyid/lib.php');
        $sink = $this->redirectEvents();
        verifyid_view($verifyid, $course, $cm, $context);
        $events = $sink->get_events();
        $this->assertInstanceOf(\mod_verifyid\event\course_module_viewed::class, $events[0]);
        $this->assertEquals($context, $events[0]->get_context());
    }
}
