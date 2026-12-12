# AI Verify ID (mod_verifyid)

## Summary
AI Verify ID checks a learner's identity: they upload a photo of their ID and take a webcam photo, and AI compares
the faces and the name on the ID with their Moodle name. High scores are approved automatically, borderline ones go
to a trainer for review, and low scores are rejected.

## Release identity
Component: mod_verifyid. Release: 3.3.0. Numeric version: 2026121200. Date: 2026-12-12.

## Requirements
- Moodle 4.2 to 5.3 (tested on Moodle 4.5 and 5.3).
- Learners need a webcam, or a phone or tablet with a camera, for the webcam photo, and a photo of their ID document.
- An LMS Labs account (Site ID and API key, entered here or in AI Grader Central Config), or Bring your own AI below.

## How it works
1. The learner uploads a photo of their passport, driver's licence or national ID card.
2. The learner takes a webcam photo in the browser.
3. The photos and the learner's name are sent to LMS Labs (or the site's own AI) to compare. The result is stored with
   the attempt: verified (at or above the auto-approve threshold), pending trainer review, or rejected.
4. Trainers review pending attempts on the review page. In separate groups mode they see only their own groups.
5. Activity completion can require a verified identity.

## Credits and data
By default each check runs at LMS Labs and uses 1 credit. The ID photo, the webcam photo and the learner's first, last
and full name leave the site for the check. The photos, the scores, the name read from the ID and the AI response are
stored in Moodle and are covered by the Privacy API (export and delete).

## Bring your own AI
With a yearly LMS Labs licence, an administrator can choose the site's own AI for vision in AI Grader Central Config
(`local_aiconfig`), with an OpenAI or Anthropic key. The check then runs on that AI, with the same instructions and
scoring, and uses no credits. Moodle's built-in AI cannot compare pictures, so it needs an own key.

## Installation
Install through the Moodle plugin installation interface and complete the standard upgrade. Then enter the Site ID and
API key under Site administration > Plugins > Activity modules > AI Verify ID.

## Licence
GNU GPL v3 or later. See LICENSE in this package.
