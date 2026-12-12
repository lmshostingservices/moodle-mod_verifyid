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

namespace mod_verifyid\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;

#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
/**
 * Privacy provider tests for AI Verify ID.
 *
 * @package    mod_verifyid
 * @category   test
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_verifyid\privacy\provider
 */
final class provider_test extends provider_testcase {
    /** @var string A 1x1 PNG as a data URL. */
    const PNG = 'data:image/png;base64,' .
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    /**
     * A course with one activity, a learner with an attempt and the trainer who reviewed it.
     *
     * @return array [context, learner, trainer, instance]
     */
    private function setup_data(): array {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $instance = $gen->create_module('verifyid', ['course' => $course->id]);
        $learner = $gen->create_and_enrol($course, 'student');
        $trainer = $gen->create_and_enrol($course, 'teacher');
        $gen->get_plugin_generator('mod_verifyid')->create_attempt([
            'verifyidid' => $instance->id,
            'userid' => $learner->id,
            'status' => 'verified',
            'similarity' => 91.5,
            'facesimilarity' => 93,
            'namesimilarity' => 88,
            'extractedname' => 'SAM LEARNER',
            'documenttype' => 'passport',
            'idimage' => self::PNG,
            'selfie' => 'data:image/jpeg;base64,' . base64_encode('jpegbytes'),
            'airesponse' => '{"similarity":91.5}',
            'reviewerid' => $trainer->id,
            'reviewcomment' => 'Looks right',
            'timereviewed' => time(),
        ]);
        return [\context_module::instance($instance->cmid), $learner, $trainer, $instance];
    }

    /**
     * Every stored column is declared.
     */
    public function test_metadata_declares_every_column(): void {
        global $DB;
        $this->resetAfterTest();
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('mod_verifyid'));
        $declared = [];
        foreach ($collection->get_collection() as $item) {
            if ($item->get_name() === 'verifyid_attempts') {
                $declared = array_keys($item->get_privacy_fields());
            }
        }
        $columns = array_diff(array_keys($DB->get_columns('verifyid_attempts')), ['id', 'verifyidid']);
        $this->assertEqualsCanonicalizing(array_values($columns), $declared);
    }

    /**
     * Learner and reviewer are both found, in contexts and in user lists.
     */
    public function test_contexts_and_users(): void {
        [$context, $learner, $trainer] = $this->setup_data();
        $this->assertEquals([$context->id], provider::get_contexts_for_userid($learner->id)->get_contextids());
        $this->assertEquals([$context->id], provider::get_contexts_for_userid($trainer->id)->get_contextids());

        $userlist = new userlist($context, 'mod_verifyid');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$learner->id, $trainer->id], $userlist->get_userids());
    }

    /**
     * The export holds every field and both photos.
     */
    public function test_export_includes_photos_and_all_fields(): void {
        [$context, $learner, $trainer] = $this->setup_data();
        $this->export_context_data_for_user($learner->id, $context, 'mod_verifyid');
        $writer = writer::with_context($context);
        $this->assertTrue($writer->has_any_data());

        $attempts = $writer->get_data([get_string('pluginname', 'mod_verifyid')]);
        $this->assertEmpty((array) $attempts);
        $attemptid = $this->get_attemptid($learner->id);
        $subcontext = [get_string('pluginname', 'mod_verifyid'), get_string('privacy:attempt', 'mod_verifyid', $attemptid)];
        $data = $writer->get_data($subcontext);
        $this->assertEquals('verified', $data->status);
        $this->assertEquals('SAM LEARNER', $data->extractedname);
        $this->assertEquals('passport', $data->documenttype);
        $this->assertEquals(93, $data->facesimilarity);
        $this->assertEquals(88, $data->namesimilarity);
        $this->assertEquals('Looks right', $data->reviewcomment);
        $this->assertEquals(91.5, $data->airesponse->similarity);
        $this->assertNotEmpty($data->timereviewed);

        $this->assertEquals(
            base64_decode(substr(self::PNG, strlen('data:image/png;base64,'))),
            $writer->get_custom_file($subcontext, 'id_document.png')
        );
        $this->assertEquals('jpegbytes', $writer->get_custom_file($subcontext, 'webcam_photo.jpg'));

        // The trainer gets their decision, not the learner's photos.
        writer::reset();
        $this->export_context_data_for_user($trainer->id, $context, 'mod_verifyid');
        $writer = writer::with_context($context);
        $reviews = $writer->get_data([get_string('pluginname', 'mod_verifyid'), get_string('privacy:reviews', 'mod_verifyid')]);
        $this->assertCount(1, $reviews->reviews);
        $this->assertEquals('Looks right', $reviews->reviews[0]->reviewcomment);
        $this->assertEmpty($writer->get_custom_file($subcontext, 'id_document.png'));
    }

    /**
     * Deleting the reviewer keeps the learner's attempt but drops the reviewer's id; deleting the learner removes it.
     */
    public function test_delete_for_user(): void {
        global $DB;
        [$context, $learner, $trainer] = $this->setup_data();

        provider::delete_data_for_user(new approved_contextlist($trainer, 'mod_verifyid', [$context->id]));
        $this->assertEquals(1, $DB->count_records('verifyid_attempts', ['userid' => $learner->id]));
        $this->assertEquals(0, $DB->count_records('verifyid_attempts', ['reviewerid' => $trainer->id]));

        provider::delete_data_for_user(new approved_contextlist($learner, 'mod_verifyid', [$context->id]));
        $this->assertEquals(0, $DB->count_records('verifyid_attempts', ['userid' => $learner->id]));
    }

    /**
     * Deleting a list of users and a whole context.
     */
    public function test_delete_for_users_and_context(): void {
        global $DB;
        [$context, $learner, $trainer, $instance] = $this->setup_data();
        $other = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('mod_verifyid')->create_attempt([
            'verifyidid' => $instance->id, 'userid' => $other->id,
        ]);

        provider::delete_data_for_users(new approved_userlist($context, 'mod_verifyid', [$learner->id]));
        $this->assertEquals(0, $DB->count_records('verifyid_attempts', ['userid' => $learner->id]));
        $this->assertEquals(1, $DB->count_records('verifyid_attempts', ['userid' => $other->id]));

        provider::delete_data_for_all_users_in_context($context);
        $this->assertEquals(0, $DB->count_records('verifyid_attempts', ['verifyidid' => $instance->id]));
    }

    /**
     * The id of a learner's attempt.
     *
     * @param int $userid Learner.
     * @return int
     */
    private function get_attemptid(int $userid): int {
        global $DB;
        return (int) $DB->get_field('verifyid_attempts', 'id', ['userid' => $userid]);
    }
}
