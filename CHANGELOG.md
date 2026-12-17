# Changelog

## [4.0.1] - 2026-12-17

### Changed
- Wording only: the last mentions of the old name "AI Verify ID" are gone. Nothing to do after upgrading.

## [4.0.0] - 2026-12-17

### Changed
- The identity check now runs as built-in checks in the learner's own browser. The face on the ID is compared with the webcam photo, and the name printed on the ID is read and matched with the learner's Moodle name, by libraries bundled in the plugin. The photos are only ever sent to your Moodle site, never to LMS Labs or any other company, and no credits are used.
- Renamed to Verify ID.
- The webcam guide now shows a tick only when a real face is found, and a webcam photo with no face is not accepted.
- If the checks cannot run on a learner's device, or no face is found on the ID, the check goes to a trainer instead of being decided automatically. Without a readable name it is never approved automatically.
- The review page shows the document type in words, and "Not checked" when the face check could not run.
- Removed: the LMS Labs Site ID, API key and API URL settings (saved values are deleted on upgrade) and Bring your own AI. The stored check result is now called "check details" and no longer keeps the full text read from the ID.
- Upgrade note: the plugin ZIP is larger because it includes the face and text libraries. Nothing else to do after upgrading.

## [3.3.0] - 2026-12-12

### Changed (Moodle Marketplace review MMRT-359)
- Privacy: a data export now includes both photos (ID document and webcam photo) as files, and every stored detail: the name read from the ID, the document type, the face and name scores, the full AI response, and the trainer's decision, comment and date. Trainers' own review decisions are exported and, when a trainer's data is deleted, their name is removed from the attempts they reviewed. Every stored field is declared in the privacy metadata.
- Groups: the review page, the pending count and the approve/reject action follow the activity's group mode. In separate groups, a trainer without "Access all groups" sees and decides only on learners in their own groups. The activity settings now offer a group mode.
- Logging: viewing the activity, the activity list, submitting a check and reviewing one are now logged as standard Moodle events.
- A second submission now shows a clear message instead of a missing-string placeholder.
- The learner page and the review page now use Moodle web services, AMD JavaScript and templates; the old ajax.php is gone. All on-screen text uses language strings. The review page also shows the name read from the ID, the document type and the face and name scores.
- Requires Moodle 4.2 or later (tested on 4.5 and 5.3). Nothing to do after upgrading.

## [3.2.1] - 2026-12-07

### Changed
- Supports Moodle 5.3. The declared supported range now runs to Moodle 5.3 (tested on 5.3.2), so the plugins overview no longer warns that this plugin does not support the site's Moodle version. Also tidies the code so it passes Moodle's own plugin checks (code style, documentation and build files only; no change to how it works). Nothing to do after upgrading.

## [3.2.0] - 2026-11-26

- Added Bring your own AI. When an administrator chooses the site's own AI for vision in AI Grader Central
  Config (a yearly LMS Labs licence, with an OpenAI or Anthropic key), the face and name check runs on that AI
  instead of at LMS Labs and uses no credits. It uses the same instructions, AI settings and 60/40 face and name
  score as the LMS Labs service; this was checked against the service's own code on 43,000 generated requests and
  AI answers, with no differences. Moodle's built-in AI cannot compare pictures, so it needs an own key.
- The privacy metadata now declares where the photos and the learner's name are sent: LMS Labs, or the site's
  own AI.

## [3.1.17] - 2026-11-24

- Fixed: "Student must be verified" never completed the activity on Moodle 4.x and 5.x, so learners stayed stuck after their ID was approved. The rule is now a proper Moodle completion rule: the activity completes as soon as an attempt is verified, by AI or by a trainer, and the rule shows on the activity and in completion reports.
- The rule now also works on the bulk "Default activity completion" page (Moodle 4.3 and later).
- Added a test data generator, so the activity can be created by Moodle's automated tests and by demo and course-building tools. Tests cover creating, listing, deleting, backing up and restoring the activity.

## 3.1.16 (2026-10-15)

- Restore release evidence with version-aligned archive metadata and an immutable new release identity.
- Preserve all runtime code from the previously distributed 3.1.15 archive.

## Historical archive notes

# Changelog - Verify ID Activity Module (earlier releases)

All notable changes to this plugin will be documented in this file.

## [3.1.2] - 2025-12-22

### Fixed
- Fixed PHP 8.4 implicit nullable parameter deprecation warnings in add_instance and update_instance functions

## [3.1.1] - 2025-12-22

### Changed
- Added official Moodle 5.x compatibility declaration (`$plugin->supported = [400, 500]`)



## [3.1.0] - 2025-12-20

### Changed
- Migrated to centralized download architecture
- Updated versioned ZIP filename

## [3.0.0] - 2025-12-01

### Added
- Enhanced identity verification
- Photo ID matching
- Liveness detection
- Mobile camera support

## [1.0.0] - 2025-06-01

### Added
- Initial release
- AI-powered identity verification
- Moodle 4.0+ compatibility
