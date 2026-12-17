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

/**
 * The built-in identity checks, scored on this Moodle site.
 *
 * The learner's browser does the heavy work with libraries bundled in this plugin (lib/faceapi and lib/tesseract):
 * it turns the face on the ID and the face in the webcam photo into 128-number face descriptions, and reads the
 * printed text on the ID. Nothing is sent anywhere except this Moodle site. This class compares the two face
 * descriptions, looks for the learner's Moodle name in the text read from the ID, and works out the scores.
 *
 * @package    mod_verifyid
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class checks {
    /** @var int Numbers in a face description. */
    public const DESCRIPTOR_LENGTH = 128;

    /** @var string What the browser sends when it found no face in a photo. */
    public const NO_FACE = 'noface';

    /**
     * @var float Face distance at or below which the face match is 100%. An ID photo is older and printed, so the
     *      same person usually scores a little further apart than two webcam photos do.
     */
    public const DISTANCE_SAME = 0.4;

    /** @var float Face distance at or above which the face match is 0%. */
    public const DISTANCE_DIFFERENT = 0.75;

    /** @var float Share of the overall score that comes from the face match; the rest is the name match. */
    public const FACE_WEIGHT = 0.6;

    /** @var int Longest text read from an ID that is accepted, in characters. */
    public const MAX_TEXT = 4000;

    /** @var string Recorded with every result, so trainers and admins can see how it was checked. */
    public const METHOD = 'Built-in checks in the learner\'s browser: face-api 1.7.15 faces, Tesseract.js 7 text reading';

    /**
     * Check a face description sent by the browser.
     *
     * @param string $value JSON list of 128 numbers, 'noface', or empty when the check could not run.
     * @return array|string|null The numbers, 'noface', or null when there is no usable description.
     */
    public static function clean_descriptor(string $value) {
        $value = trim($value);
        if ($value === self::NO_FACE) {
            return self::NO_FACE;
        }
        if ($value === '' || strlen($value) > 4000) {
            return null;
        }
        $numbers = json_decode($value, true);
        $keys = range(0, self::DESCRIPTOR_LENGTH - 1);
        if (!is_array($numbers) || array_keys($numbers) !== $keys) {
            return null;
        }
        foreach ($numbers as $number) {
            if ((!is_int($number) && !is_float($number)) || !is_finite((float) $number) || abs($number) > 10) {
                return null;
            }
        }
        return array_map('floatval', $numbers);
    }

    /**
     * Compare two face descriptions.
     *
     * @param float[] $a First description.
     * @param float[] $b Second description.
     * @return array [distance, match 0-100]
     */
    public static function compare_faces(array $a, array $b): array {
        $sum = 0.0;
        for ($i = 0; $i < self::DESCRIPTOR_LENGTH; $i++) {
            $diff = $a[$i] - $b[$i];
            $sum += $diff * $diff;
        }
        $distance = sqrt($sum);
        $share = (self::DISTANCE_DIFFERENT - $distance) / (self::DISTANCE_DIFFERENT - self::DISTANCE_SAME);
        return [round($distance, 4), (int) round(100 * max(0, min(1, $share)))];
    }

    /**
     * Upper-case Latin letters and spaces only, so names compare across accents, case and punctuation.
     *
     * @param string $text
     * @return string
     */
    public static function normalise(string $text): string {
        $text = \core_text::strtoupper(\core_text::specialtoascii($text));
        $text = preg_replace('/[^A-Z]+/', ' ', $text);
        return trim($text);
    }

    /**
     * How alike two words are, 0 to 1, from their edit distance.
     *
     * @param string $a
     * @param string $b
     * @return float
     */
    public static function word_likeness(string $a, string $b): float {
        $longest = max(strlen($a), strlen($b));
        if ($longest === 0) {
            return 0.0;
        }
        return max(0.0, 1 - levenshtein($a, $b) / $longest);
    }

    /**
     * The words of the text read from an ID, with a passport-style machine-readable zone also split into words.
     *
     * In the machine-readable zone the name is written as SURNAME<<GIVEN<NAMES, and text reading often turns the
     * filler character < into K, so runs of fillers are treated as spaces.
     *
     * @param string $text Text read from the ID.
     * @return array [words of the text, the name from the machine-readable zone or '']
     */
    public static function id_words(string $text): array {
        $mrzname = '';
        $words = [];
        foreach (preg_split('/\R/', $text) as $line) {
            $compact = strtoupper(preg_replace('/\s+/', '', $line));
            if (preg_match('/^[PIA][A-Z<]([A-Z<]{3})([A-Z<]+)$/', $compact, $m) && strpos($compact, '<<') !== false) {
                $name = preg_replace('/(?:<|K(?=<))+$/', '', $m[2]);
                $parts = preg_split('/<<+/', $name, 2);
                $surname = trim(str_replace('<', ' ', $parts[0]));
                $given = isset($parts[1]) ? trim(preg_replace('/<+|(?<=[A-Z])K{2,}/', ' ', $parts[1])) : '';
                if ($surname !== '') {
                    $mrzname = trim($given . ' ' . $surname);
                    $words = array_merge($words, explode(' ', self::normalise($mrzname)));
                }
            }
            // Text reading sometimes mistakes letters in a name for look-alike digits.
            $plain = self::normalise(preg_replace_callback(
                '/(?<=[A-Za-z])[0158]|[0158](?=[A-Za-z])/',
                fn($m) => ['0' => 'O', '1' => 'I', '5' => 'S', '8' => 'B'][$m[0]],
                $line
            ));
            if ($plain !== '') {
                $words = array_merge($words, explode(' ', $plain));
            }
        }
        return [array_values(array_filter($words, fn($w) => strlen($w) >= 2)), $mrzname];
    }

    /**
     * Look for the learner's name in the text read from the ID.
     *
     * Each part of the first name and the last name is matched to the most alike word on the ID (two neighbouring
     * words are also tried together, for names split across a line). The score is the average likeness of the first
     * name and of the last name, so name order, middle names and accents do not matter.
     *
     * @param string $firstname The learner's Moodle first name.
     * @param string $lastname The learner's Moodle last name.
     * @param string $text Text read from the ID.
     * @return array ['score' => 0-100, 'name' => the name as read from the ID, or '']
     */
    public static function match_name(string $firstname, string $lastname, string $text): array {
        [$words, $mrzname] = self::id_words($text);
        $candidates = $words;
        for ($i = 0; $i + 1 < count($words); $i++) {
            $candidates[] = $words[$i] . $words[$i + 1];
        }
        $found = [];
        $partscores = [];
        foreach ([$firstname, $lastname] as $part) {
            $tokens = array_filter(explode(' ', self::normalise($part)), fn($t) => strlen($t) >= 2);
            if (!$tokens) {
                continue;
            }
            $sum = 0.0;
            foreach ($tokens as $token) {
                $best = 0.0;
                $bestword = '';
                foreach ($candidates as $word) {
                    $likeness = self::word_likeness($token, $word);
                    if ($likeness > $best) {
                        [$best, $bestword] = [$likeness, $word];
                    }
                }
                $sum += $best;
                if ($best >= 0.6) {
                    $found[] = $bestword;
                }
            }
            $partscores[] = $sum / count($tokens);
        }
        if (!$partscores) {
            return ['score' => 0, 'name' => ''];
        }
        $name = $mrzname !== '' ? $mrzname : implode(' ', array_unique($found));
        return ['score' => (int) round(100 * array_sum($partscores) / count($partscores)), 'name' => $name];
    }

    /**
     * The kind of ID document, from words printed on it.
     *
     * @param string $text Text read from the ID.
     * @return string passport, drivers_license, national_id, student_id or unknown
     */
    public static function document_type(string $text): string {
        $plain = ' ' . self::normalise($text) . ' ';
        $compact = strtoupper(preg_replace('/\s+/', '', $text));
        if (
            preg_match('/\b(PASSPORT|PASSEPORT|PASAPORTE|PASSAPORTO|REISEPASS|PASPOORT)\b/', $plain) ||
                preg_match('/(^|\n)P[<K][A-Z]{3}/', strtoupper(preg_replace('/[ \t]+/', '', $text)))
        ) {
            return 'passport';
        }
        if (preg_match('/\b(DRIVER|DRIVERS|DRIVING|LICENCE|LICENSE|FUHRERSCHEIN|PERMIS DE CONDUIRE|LICENCIA)\b/', $plain)) {
            return 'drivers_license';
        }
        if (preg_match('/\bSTUDENT\b/', $plain)) {
            return 'student_id';
        }
        if (
            preg_match('/\b(NATIONAL|IDENTITY|IDENTITE|IDENTIDAD|PERSONALAUSWEIS|IDENTITEIT)\b/', $plain) ||
                preg_match('/I[<D][A-Z]{3}/', $compact)
        ) {
            return 'national_id';
        }
        return 'unknown';
    }

    /**
     * Score an identity check and decide its status.
     *
     * @param string $iddescriptor Face description of the ID photo, from the browser.
     * @param string $selfiedescriptor Face description of the webcam photo, from the browser.
     * @param string $idtext Text the browser read from the ID; empty when it could not read it.
     * @param string $firstname The learner's first name.
     * @param string $lastname The learner's last name.
     * @param int $autoapprove Overall score at or above which the check is verified.
     * @param int $reviewthreshold Overall score at or above which a trainer reviews it.
     * @return array status, similarity, facesimilarity, namesimilarity, extractedname, documenttype and details
     */
    public static function score(
        string $iddescriptor,
        string $selfiedescriptor,
        string $idtext,
        string $firstname,
        string $lastname,
        int $autoapprove,
        int $reviewthreshold
    ): array {
        $idface = self::clean_descriptor($iddescriptor);
        $selfieface = self::clean_descriptor($selfiedescriptor);
        $idtext = \core_text::substr(trim($idtext), 0, self::MAX_TEXT);

        $details = ['method' => self::METHOD];
        $face = null;
        if (is_array($idface) && is_array($selfieface)) {
            [$details['facedistance'], $face] = self::compare_faces($idface, $selfieface);
        } else if ($idface === self::NO_FACE || $selfieface === self::NO_FACE) {
            $details['facenote'] = $idface === self::NO_FACE ? 'No face found on the ID photo.' :
                'No face found in the webcam photo.';
        } else {
            $details['facenote'] = 'The face check could not run in the learner\'s browser.';
        }

        $name = null;
        $extracted = '';
        if (self::normalise($idtext) !== '') {
            $match = self::match_name($firstname, $lastname, $idtext);
            $name = $match['score'];
            $extracted = $match['name'];
        } else {
            $details['namenote'] = 'No text could be read from the ID photo.';
        }
        $documenttype = self::document_type($idtext);

        if ($face === null) {
            // Without a face comparison nothing is decided automatically: a trainer looks at the photos.
            $similarity = null;
            $status = 'pending';
        } else if ($name === null) {
            // Without the name the check is never approved automatically, only passed to a trainer or rejected.
            $similarity = $face;
            $status = $face >= $reviewthreshold ? 'pending' : 'rejected';
        } else {
            $similarity = (int) round($face * self::FACE_WEIGHT + $name * (1 - self::FACE_WEIGHT));
            if ($similarity >= $autoapprove) {
                $status = 'verified';
            } else if ($similarity >= $reviewthreshold) {
                $status = 'pending';
            } else {
                $status = 'rejected';
            }
        }
        $details += ['facematch' => $face, 'namematch' => $name, 'overall' => $similarity, 'documenttype' => $documenttype,
            'nameonid' => $extracted];

        return [
            'status' => $status,
            'similarity' => $similarity,
            'facesimilarity' => $face,
            'namesimilarity' => $name,
            'extractedname' => $extracted === '' ? null : \core_text::substr($extracted, 0, 255),
            'documenttype' => $documenttype,
            'details' => $details,
        ];
    }
}
