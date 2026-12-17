# Verify ID (mod_verifyid)

## Summary
Verify ID checks a learner's identity: they upload a photo of their ID and take a webcam photo. Built-in checks in the
learner's own browser compare the face on the ID with the webcam photo and read the name on the ID, and Moodle compares
it with their Moodle name. High scores are approved automatically, borderline ones go to a trainer for review, and low
scores are rejected. The photos never leave your Moodle site.

## Release identity
Component: mod_verifyid. Release: 4.0.0. Numeric version: 2026121700. Date: 2026-12-17.

## Requirements
- Moodle 4.2 to 5.3 (tested on Moodle 4.5 and 5.3).
- Learners need a webcam, or a phone or tablet with a camera, for the webcam photo, and a photo of their ID document.
- A current browser (Chrome, Edge, Firefox or Safari). No account, API key or credits are needed.

## How it works
1. The learner uploads a photo of their passport, driver's licence or national ID card. Their browser finds the face
   on it and reads the printed text.
2. The learner takes a webcam photo. An oval guide shows when their face is found; a photo with no face is not accepted.
3. The browser sends the photos, two face descriptions (128 numbers each) and the text from the ID to this Moodle site
   only. Moodle compares the faces, looks for the learner's first and last name in the text, and stores the result:
   verified (at or above the auto-approve threshold), pending trainer review, or rejected. The overall score is 60%
   face match and 40% name match.
4. If the checks cannot run on a learner's device, or no face is found on the ID, a trainer decides. Without a
   readable name a check is never approved automatically.
5. Trainers review pending attempts on the review page. In separate groups mode they see only their own groups.
6. Activity completion can require a verified identity.

## Privacy and security
The face and text libraries and their data are bundled in this plugin (lib/faceapi and lib/tesseract) and loaded from
your Moodle site. Nothing is sent to LMS Labs or any other company. The photos, the scores, the name read from the ID
and the document type are stored in Moodle and are covered by the Privacy API (export and delete); the full text read
from the ID is not stored.

Because the face descriptions and the text come from the learner's browser, a determined learner could tamper with
them. For high-stakes checks, set the auto-approve threshold above 100 so a trainer confirms every check.

## Installation
Install through the Moodle plugin installation interface and complete the standard upgrade. Optionally adjust the
thresholds under Site administration > Plugins > Activity modules > Verify ID.

## Third-party libraries
- face-api 1.7.15 (MIT), in lib/faceapi.
- Tesseract.js 7.0.0 with tesseract.js-core 6.1.2 and the English Tesseract data (Apache 2.0), in lib/tesseract.

## Licence
GNU GPL v3 or later. See LICENSE in this package.
