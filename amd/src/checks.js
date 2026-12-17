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
 * The built-in identity checks, run in the learner's own browser.
 *
 * The libraries and their data ship inside this plugin (lib/faceapi and lib/tesseract) and are loaded
 * from this Moodle site only. Faces become 128-number face descriptions and the ID's printed text is
 * read on the learner's device; Moodle compares them and scores the check. Photos are never sent
 * anywhere except this Moodle site.
 *
 * @module     mod_verifyid/checks
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Config from 'core/config';

/** @var {String} No face was found in the photo. */
export const NO_FACE = 'noface';

/** @var {Number} Longest side a photo is scaled down to before it is checked. */
const MAX_SIDE = 1600;

let faceLoading = null;
let textReader = null;

/**
 * Base URL of a bundled library.
 *
 * @param {String} name faceapi or tesseract.
 * @returns {String}
 */
const libUrl = (name) => Config.wwwroot + '/mod/verifyid/lib/' + name + '/';

/**
 * Add a bundled script to the page once.
 *
 * The bundled copies are wrapped so that they never see RequireJS (see each readme_moodle.txt).
 *
 * @param {String} src Script URL.
 * @param {String} global Name of the global the script defines.
 * @returns {Promise<Object>}
 */
const loadScript = (src, global) => new Promise((resolve, reject) => {
    if (window[global]) {
        resolve(window[global]);
        return;
    }
    const script = document.createElement('script');
    script.src = src;
    script.onload = () => (window[global] ? resolve(window[global]) : reject(new Error(global + ' did not load')));
    script.onerror = () => reject(new Error(global + ' did not load'));
    document.head.appendChild(script);
});

/**
 * Load the face library and its three small models, once per page.
 *
 * @returns {Promise<Object>} The face-api library, ready to use.
 */
export const loadFaces = () => {
    if (!faceLoading) {
        faceLoading = loadScript(libUrl('faceapi') + 'face-api.js', 'faceapi').then(async(faceapi) => {
            const models = libUrl('faceapi') + 'model';
            await faceapi.nets.tinyFaceDetector.loadFromUri(models);
            await faceapi.nets.faceLandmark68TinyNet.loadFromUri(models);
            await faceapi.nets.faceRecognitionNet.loadFromUri(models);
            return faceapi;
        });
        faceLoading.catch(() => {
            faceLoading = null;
        });
    }
    return faceLoading;
};

/**
 * A photo as a canvas, scaled down so its longest side is at most MAX_SIDE pixels.
 *
 * @param {HTMLImageElement|HTMLVideoElement|HTMLCanvasElement} input
 * @returns {HTMLCanvasElement}
 */
const toCanvas = (input) => {
    const width = input.videoWidth || input.naturalWidth || input.width;
    const height = input.videoHeight || input.naturalHeight || input.height;
    const scale = Math.min(1, MAX_SIDE / Math.max(width, height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(width * scale);
    canvas.height = Math.round(height * scale);
    canvas.getContext('2d').drawImage(input, 0, 0, canvas.width, canvas.height);
    return canvas;
};

/**
 * Part of a canvas, as a new canvas.
 *
 * @param {HTMLCanvasElement} canvas
 * @param {Number} x
 * @param {Number} y
 * @param {Number} width
 * @param {Number} height
 * @returns {HTMLCanvasElement}
 */
const crop = (canvas, x, y, width, height) => {
    const part = document.createElement('canvas');
    part.width = Math.round(width);
    part.height = Math.round(height);
    part.getContext('2d').drawImage(canvas, x, y, width, height, 0, 0, part.width, part.height);
    return part;
};

/**
 * Find the most certain face in a photo and describe it.
 *
 * On an ID the face is small, so the photo is also searched in overlapping parts.
 *
 * @param {Object} faceapi
 * @param {HTMLCanvasElement} canvas
 * @param {Boolean} small Whether the face may be small in the photo (an ID).
 * @returns {Promise<Object|null>} face-api result with a descriptor, or null.
 */
const bestFace = async(faceapi, canvas, small) => {
    const find = (input, size) => faceapi
        .detectSingleFace(input, new faceapi.TinyFaceDetectorOptions({inputSize: size, scoreThreshold: 0.4}))
        .withFaceLandmarks(true)
        .withFaceDescriptor();
    let best = await find(canvas, small ? 608 : 320);
    if (best || !small) {
        return best;
    }
    const w = canvas.width * 0.6;
    const h = canvas.height * 0.6;
    for (const [x, y] of [[0, 0], [canvas.width - w, 0], [0, canvas.height - h], [canvas.width - w, canvas.height - h]]) {
        const found = await find(crop(canvas, x, y, w, h), 416);
        if (found && (!best || found.detection.score > best.detection.score)) {
            best = found;
        }
    }
    return best;
};

/**
 * Describe the face in a photo.
 *
 * @param {HTMLImageElement|HTMLVideoElement|HTMLCanvasElement} input The photo.
 * @param {Boolean} small Whether the face may be small in the photo (an ID).
 * @returns {Promise<String>} JSON list of 128 numbers, NO_FACE, or an empty string if the check
 *     could not run on this device (a trainer then looks at the photos).
 */
export const describeFace = async(input, small = false) => {
    try {
        const faceapi = await loadFaces();
        const result = await bestFace(faceapi, toCanvas(input), small);
        if (!result) {
            return NO_FACE;
        }
        return JSON.stringify(Array.from(result.descriptor, (value) => Math.round(value * 100000) / 100000));
    } catch (error) {
        return '';
    }
};

/**
 * Whether a face can be seen in a video frame right now (for the camera guide).
 *
 * @param {HTMLVideoElement} video
 * @returns {Promise<Boolean|null>} null when the check cannot run on this device.
 */
export const seesFace = async(video) => {
    try {
        const faceapi = await loadFaces();
        const found = await faceapi.detectSingleFace(video,
            new faceapi.TinyFaceDetectorOptions({inputSize: 224, scoreThreshold: 0.5}));
        return !!found;
    } catch (error) {
        return null;
    }
};

/**
 * Read the printed text on an ID photo.
 *
 * @param {HTMLImageElement|HTMLCanvasElement} input The ID photo.
 * @returns {Promise<String>} The text, or an empty string if it could not be read on this device.
 */
export const readText = async(input) => {
    try {
        const base = libUrl('tesseract');
        const Tesseract = await loadScript(base + 'tesseract.min.js', 'Tesseract');
        if (!textReader) {
            textReader = Tesseract.createWorker('eng', 1, {
                workerPath: base + 'worker.min.js',
                corePath: base + 'tesseract-core-lstm.wasm.js',
                langPath: base.replace(/\/$/, ''),
                workerBlobURL: false,
                cacheMethod: 'none',
            });
            textReader.catch(() => {
                textReader = null;
            });
        }
        const worker = await textReader;
        const {data} = await worker.recognize(toCanvas(input));
        return (data.text || '').slice(0, 4000);
    } catch (error) {
        return '';
    }
};
