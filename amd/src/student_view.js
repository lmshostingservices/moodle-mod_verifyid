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
 * Learner page of AI Verify ID: ID photo upload, webcam photo and submission.
 *
 * @module     mod_verifyid/student_view
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import {getString} from 'core/str';

/**
 * Rough skin-tone check in the middle of the frame. Advisory only: it never blocks the capture.
 *
 * @param {ImageData} imageData Frame pixels.
 * @param {number} width Frame width.
 * @param {number} height Frame height.
 * @returns {boolean}
 */
const detectFace = (imageData, width, height) => {
    const data = imageData.data;
    const startX = Math.floor(width / 2 - width * 0.2);
    const endX = Math.floor(width / 2 + width * 0.2);
    const startY = Math.floor(height / 2 - height * 0.25);
    const endY = Math.floor(height / 2 + height * 0.25);
    let skin = 0;
    let total = 0;
    for (let y = startY; y < endY; y += 4) {
        for (let x = startX; x < endX; x += 4) {
            const idx = (y * width + x) * 4;
            const r = data[idx];
            const g = data[idx + 1];
            const b = data[idx + 2];
            const max = Math.max(r, g, b);
            const min = Math.min(r, g, b);
            if (r > 80 && g > 40 && b > 20 && r > g && r > b && (max - min) > 15 && Math.abs(r - g) > 15) {
                skin++;
            }
            total++;
        }
    }
    return total > 0 && skin / total > 0.15;
};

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

    const updateSubmit = () => {
        $('submit-btn').disabled = !(idImage && selfie);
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
            updateSubmit();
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

        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', {willReadFrequently: true});
        timer = setInterval(() => {
            if (video.readyState !== 4) {
                return;
            }
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0);
            const detected = detectFace(ctx.getImageData(0, 0, canvas.width, canvas.height), canvas.width, canvas.height);
            if (detected !== faceDetected) {
                faceDetected = detected;
                $('face-frame').classList.toggle('face-detected', detected);
                $('face-tick').classList.toggle('visible', detected);
                setHint(detected ? 'face_hint_ready' : 'face_hint_position', detected);
            }
        }, 200);
    };

    $('start-camera-btn').addEventListener('click', startCamera);

    $('capture-btn').addEventListener('click', () => {
        const video = $('verifyid-video');
        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        selfie = canvas.toDataURL('image/jpeg', 0.9);
        preview($('selfie-preview'), selfie);
        stopCamera();
        $('camera-container').classList.add('d-none');
        $('retake-btn').classList.remove('d-none');
        $('step2-check').classList.remove('d-none');
        updateSubmit();
    });

    $('retake-btn').addEventListener('click', () => {
        selfie = null;
        faceDetected = false;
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
            args: {cmid: cmid, idimage: idImage, selfie: selfie},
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
