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
 * Trainer review page of AI Verify ID: search by name, approve or reject.
 *
 * @module     mod_verifyid/review
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';

/**
 * Wire up the review page.
 *
 * @param {number} cmid Course module id.
 */
export const init = (cmid) => {
    const root = document.getElementById('verifyid-review');
    if (!root) {
        return;
    }

    const search = root.querySelector('[data-region="verifyid-search"]');
    if (search) {
        search.addEventListener('input', () => {
            const query = search.value.toLowerCase().trim();
            root.querySelectorAll('[data-region="verifyid-attempt"]').forEach((card) => {
                const name = card.dataset.studentName || '';
                card.classList.toggle('d-none', query !== '' && name.indexOf(query) === -1);
            });
        });
    }

    root.addEventListener('click', (e) => {
        const button = e.target.closest('[data-action="verifyid-review"]');
        if (!button) {
            return;
        }
        e.preventDefault();
        const card = button.closest('[data-region="verifyid-attempt"]');
        const comment = card.querySelector('[data-region="verifyid-comment"]');
        card.querySelectorAll('[data-action="verifyid-review"]').forEach((b) => {
            b.disabled = true;
        });
        Ajax.call([{
            methodname: 'mod_verifyid_review_attempt',
            args: {
                cmid: cmid,
                attemptid: parseInt(button.dataset.attemptid, 10),
                approve: button.dataset.decision === 'approve',
                comment: comment ? comment.value : '',
            },
        }])[0].then(() => {
            window.location.reload();
            return null;
        }).catch((error) => {
            card.querySelectorAll('[data-action="verifyid-review"]').forEach((b) => {
                b.disabled = false;
            });
            Notification.exception(error);
        });
    });
};
