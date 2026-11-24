/**
 * @file
 * Prints the AP style transform of every fixture case as JSON, plus the
 * fallback names, for the PHPUnit test (ApStyleTransformTest).
 */
'use strict';

const path = require('node:path');
const ap = require(path.join(__dirname, '..', '..', 'js', 'ap-style.js'));
const fixture = require(path.join(__dirname, '..', 'fixtures', 'ap-style-cases.json'));

process.stdout.write(JSON.stringify({
  results: fixture.cases.map(([, input, , options]) => ap.transform(input, { year: fixture.year, ...options })),
  defaults: ap.DEFAULTS,
  minutes: Array.from({ length: 1440 }, (v, m) => ap.apTime(Math.floor(m / 60), m % 60)),
}));
