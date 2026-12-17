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
 * Learner page of Verify ID: ID photo upload, webcam photo, the built-in checks and submission.
 *
 * @module     mod_verifyid/student_view
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import {getString} from 'core/str';
import * as Checks from 'mod_verifyid/checks';

/**
 * Show an image preview inside a container.
 *
 * @param {HTMLElement} container Where to show it.
 * @param {string|null} src Data URL, or null to clear.
 */
const preview = (container, src) => {
    container.replaceChildren();
    if (src) {
        const img = document.createElement('img');
        img.src = src;
        img.alt = '';
        container.appendChild(img);
    }
};

/**
 * Wire up the learner page.
 *
 * @param {number} cmid Course module id.
 */
export const init = (cmid) => {
    const root = document.getElementById('verifyid-root');
    if (!root) {
        return;
    }
    const $ = (id) => document.getElementById(id);
    let idImage = null;
    let selfie = null;
    let stream = null;
    let timer = null;
    let faceDetected = false;
    let idDescriptor = '';
    let idText = '';
    let selfieDescriptor = '';
    let idChecking = false;
    let selfieChecking = false;

    const updateSubmit = () => {
        $('submit-btn').disabled = !(idImage && selfie) || idChecking || selfieChecking;
    };
    const setStatus = async(id, key, type) => {
        const box = $(id);
        if (!key) {
            box.className = 'verifyid-check-status d-none';
            box.textContent = '';
            return;
        }
        box.textContent = await getString(key, 'mod_verifyid');
        box.className = 'verifyid-check-status alert alert-' + type;
    };
    const loadImage = (src) => new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = () => resolve(img);
        img.onerror = reject;
        img.src = src;
    });

    // Start loading the face library straight away, so it is ready when the learner gets to it.
    Checks.loadFaces().catch(() => null);

    const checkId = async(src) => {
        idChecking = true;
        updateSubmit();
        await setStatus('id-check-status', 'checking_id', 'info');
        let img = null;
        try {
            img = await loadImage(src);
        } catch (e) {
            img = null;
        }
        const [descriptor, text] = img ? await Promise.all([Checks.describeFace(img, true), Checks.readText(img)]) : ['', ''];
        if (src !== idImage) {
            return;
        }
        idDescriptor = descriptor;
        idText = text;
        idChecking = false;
        if (descriptor === Checks.NO_FACE) {
            await setStatus('id-check-status', 'check_noface_id', 'warning');
        } else if (descriptor === '') {
            await setStatus('id-check-status', 'check_failed_id', 'warning');
        } else {
            await setStatus('id-check-status', 'check_ready_id', 'success');
        }
        updateSubmit();
    };
    const setHint = async(key, ready) => {
        $('camera-hint').textContent = await getString(key, 'mod_verifyid');
        $('camera-hint').classList.toggle('ready', ready);
    };
    const stopCamera = () => {
        if (timer) {
            clearInterval(timer);
            timer = null;
        }
        if (stream) {
            stream.getTracks().forEach((track) => track.stop());
            stream = null;
        }
    };

    $('id-file-input').addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (!file) {
            return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
            idImage = ev.target.result;
            preview($('id-preview'), idImage);
            $('upload-area').classList.add('has-file');
            $('step1-check').classList.remove('d-none');
            checkId(idImage);
        };
        reader.readAsDataURL(file);
    });

    const startCamera = async() => {
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: {facingMode: 'user', width: {ideal: 640}, height: {ideal: 480}},
            });
        } catch (err) {
            Notification.addNotification({message: await getString('error_camera_access', 'mod_verifyid'), type: 'error'});
            return;
        }
        const video = $('verifyid-video');
        video.srcObject = stream;
        $('start-camera-btn').classList.add('d-none');
        $('camera-container').classList.remove('d-none');
        $('capture-btn').disabled = false;
        await setHint('face_hint_camera_ready', false);

        let busy = false;
        timer = setInterval(async() => {
            if (video.readyState !== 4 || busy) {
                return;
            }
            busy = true;
            const seen = await Checks.seesFace(video);
            busy = false;
            // When the check cannot run here, the guide stays neutral and the photo can still be taken.
            const detected = seen === true;
            if (timer && detected !== faceDetected) {
                faceDetected = detected;
                $('face-frame').classList.toggle('face-detected', detected);
                $('face-tick').classList.toggle('visible', detected);
                setHint(detected ? 'face_hint_ready' : 'face_hint_position', detected);
            }
        }, 400);
    };

    $('start-camera-btn').addEventListener('click', startCamera);

    $('capture-btn').addEventListener('click', async() => {
        const video = $('verifyid-video');
        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        stopCamera();
        $('camera-container').classList.add('d-none');
        $('retake-btn').classList.remove('d-none');
        preview($('selfie-preview'), canvas.toDataURL('image/jpeg', 0.9));
        selfieChecking = true;
        updateSubmit();
        await setStatus('selfie-check-status', 'checking_photo', 'info');
        const descriptor = await Checks.describeFace(canvas);
        selfieChecking = false;
        if (descriptor === Checks.NO_FACE) {
            // A webcam photo is easy to take again, so one with no face is not accepted.
            await setStatus('selfie-check-status', 'check_noface_selfie', 'warning');
            selfie = null;
            updateSubmit();
            return;
        }
        await setStatus('selfie-check-status', null);
        selfie = canvas.toDataURL('image/jpeg', 0.9);
        selfieDescriptor = descriptor;
        $('step2-check').classList.remove('d-none');
        updateSubmit();
    });

    $('retake-btn').addEventListener('click', () => {
        selfie = null;
        selfieDescriptor = '';
        faceDetected = false;
        setStatus('selfie-check-status', null);
        preview($('selfie-preview'), null);
        $('retake-btn').classList.add('d-none');
        $('step2-check').classList.add('d-none');
        $('face-frame').classList.remove('face-detected');
        $('face-tick').classList.remove('visible');
        $('capture-btn').disabled = true;
        updateSubmit();
        startCamera();
    });

    $('submit-btn').addEventListener('click', () => {
        if (!idImage || !selfie) {
            return;
        }
        $('loading-overlay').classList.add('visible');
        $('submit-btn').disabled = true;
        Ajax.call([{
            methodname: 'mod_verifyid_submit_attempt',
            args: {
                cmid: cmid,
                idimage: idImage,
                selfie: selfie,
                iddescriptor: idDescriptor,
                selfiedescriptor: selfieDescriptor,
                idtext: idText,
            },
        }])[0].then(() => {
            window.location.reload();
            return null;
        }).catch((error) => {
            $('loading-overlay').classList.remove('visible');
            updateSubmit();
            Notification.exception(error);
        });
    });
};
