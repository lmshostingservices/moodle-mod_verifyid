Tesseract.js 7.0.0 (https://github.com/naptha/tesseract.js, Apache 2.0 licence)
================================================================================

Reads the printed text on a learner's ID photo in their own browser.

Files:
- tesseract.min.js: dist/tesseract.min.js from the npm package tesseract.js 7.0.0, wrapped in
    (function(define, require, exports, module) { ... })(undefined, undefined, undefined, undefined);
  so that it never sees Moodle's RequireJS and sets window.Tesseract instead.
- worker.min.js: dist/worker.min.js from the same package, unchanged (runs in a web worker).
- tesseract-core-lstm.wasm.js: from the npm package tesseract.js-core 6.1.2, unchanged (Apache 2.0, see LICENSE-core).
- eng.traineddata.gz: 4.0.0_best_int/eng.traineddata.gz from the npm package @tesseract.js-data/eng 1.0.0 (the Tesseract
  project's English data, Apache 2.0; packaged under MIT).

To upgrade: npm pack tesseract.js tesseract.js-core @tesseract.js-data/eng, copy the same files, add the same wrapper
to tesseract.min.js, and update thirdpartylibs.xml.
