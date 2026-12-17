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

#[\PHPUnit\Framework\Attributes\CoversClass(checks::class)]
/**
 * Scoring of the built-in identity checks.
 *
 * @package    mod_verifyid
 * @category   test
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_verifyid\local\checks
 */
final class checks_test extends \advanced_testcase {
    /**
     * A face description: 128 numbers, with the first one set to make two descriptions a chosen distance apart.
     *
     * @param float $first The first number.
     * @return string JSON as the browser sends it.
     */
    private function descriptor(float $first): string {
        return json_encode(array_merge([$first], array_fill(0, 127, 0.01)));
    }

    /**
     * Face descriptions from the browser are checked strictly.
     */
    public function test_clean_descriptor(): void {
        $this->assertCount(128, checks::clean_descriptor($this->descriptor(0.1)));
        $this->assertEquals('noface', checks::clean_descriptor('noface'));
        $this->assertNull(checks::clean_descriptor(''));
        $this->assertNull(checks::clean_descriptor('[1,2,3]'));
        $this->assertNull(checks::clean_descriptor(json_encode(array_fill(0, 128, 'x'))));
        $this->assertNull(checks::clean_descriptor(json_encode(array_fill(0, 128, 50))));
        $this->assertNull(checks::clean_descriptor(json_encode(array_combine(range(1, 128), array_fill(0, 128, 0.1)))));
    }

    /**
     * The face distance maps to 100% for the same person and 0% for a different one.
     */
    public function test_compare_faces(): void {
        $a = checks::clean_descriptor($this->descriptor(0.0));
        $this->assertEquals([0.3, 100], checks::compare_faces($a, checks::clean_descriptor($this->descriptor(0.3))));
        $this->assertEquals([0.9, 0], checks::compare_faces($a, checks::clean_descriptor($this->descriptor(0.9))));
        [, $middle] = checks::compare_faces($a, checks::clean_descriptor($this->descriptor(0.575)));
        $this->assertEquals(50, $middle);
    }

    /**
     * Names are found in the text read from an ID, in any order, with accents and small reading errors.
     */
    public function test_match_name(): void {
        $text = "UTOPIA PASSPORT\nSurname\nCOOPER\nGiven names\nSheldon Lee\nDate of birth 26 FEB 1980";
        $this->assertEquals(100, checks::match_name('Sheldon', 'Cooper', $text)['score']);
        $this->assertEquals(100, checks::match_name('Sheldon', 'Cóoper', $text)['score']);
        $this->assertGreaterThanOrEqual(85, checks::match_name('Sheldon', 'Cooper', "C0OPER SHELD0N")['score']);
        $this->assertLessThan(50, checks::match_name('Rajesh', 'Koothrappali', $text)['score']);
        $this->assertEquals(0, checks::match_name('', '', $text)['score']);
    }

    /**
     * The name in a passport's machine-readable zone is read even when the fillers are misread.
     */
    public function test_machine_readable_zone(): void {
        [, $name] = checks::id_words("P<UTOCOOPER<<SHELDON<LEE<<<<<<<<<<<<<<<<<<<<\nX1234567<4UTO8002266M3001012<<<<<<<<<<<<<<04");
        $this->assertEquals('SHELDON LEE COOPER', $name);
        $match = checks::match_name('Sheldon', 'Cooper', "P<UTOCOOPER<<SHELDON<LEE<<<<<<<<<<<<<<<<<<<<");
        $this->assertEquals(['score' => 100, 'name' => 'SHELDON LEE COOPER'], $match);
    }

    /**
     * Document types come from the words printed on the ID.
     */
    public function test_document_type(): void {
        $this->assertEquals('passport', checks::document_type('UTOPIA PASSPORT'));
        $this->assertEquals('passport', checks::document_type("Name\nP<UTOCOOPER<<SHELDON"));
        $this->assertEquals('drivers_license', checks::document_type('DRIVER LICENCE'));
        $this->assertEquals('national_id', checks::document_type('NATIONAL IDENTITY CARD'));
        $this->assertEquals('student_id', checks::document_type('STUDENT CARD'));
        $this->assertEquals('unknown', checks::document_type('hello'));
    }

    /**
     * The overall score and status, including when a check could not run.
     */
    public function test_score(): void {
        $this->resetAfterTest();
        $same = [$this->descriptor(0.0), $this->descriptor(0.2)];
        $other = [$this->descriptor(0.0), $this->descriptor(0.9)];
        $text = "DRIVER LICENCE\nSAM LEARNER";

        $result = checks::score($same[0], $same[1], $text, 'Sam', 'Learner', 80, 70);
        $this->assertEquals(['verified', 100, 100, 100, 'SAM LEARNER', 'drivers_license'], [$result['status'],
            $result['similarity'], $result['facesimilarity'], $result['namesimilarity'], $result['extractedname'],
            $result['documenttype']]);

        $result = checks::score($other[0], $other[1], $text, 'Sam', 'Learner', 80, 70);
        $this->assertEquals(['rejected', 40], [$result['status'], $result['similarity']]);

        // The face check could not run: a trainer decides.
        $result = checks::score('', $same[1], $text, 'Sam', 'Learner', 80, 70);
        $this->assertEquals(['pending', null, null], [$result['status'], $result['similarity'], $result['facesimilarity']]);

        // No face found on the ID: a trainer decides.
        $result = checks::score('noface', $same[1], $text, 'Sam', 'Learner', 80, 70);
        $this->assertEquals('pending', $result['status']);
        $this->assertStringContainsString('ID photo', $result['details']['facenote']);

        // No text could be read: never approved automatically.
        $result = checks::score($same[0], $same[1], '', 'Sam', 'Learner', 80, 70);
        $this->assertEquals(['pending', 100, null], [$result['status'], $result['similarity'], $result['namesimilarity']]);
        $result = checks::score($other[0], $other[1], '', 'Sam', 'Learner', 80, 70);
        $this->assertEquals('rejected', $result['status']);

        // The full text read from the ID is not kept.
        $this->assertStringNotContainsString('LICENCE', json_encode($result['details']));
    }
}
