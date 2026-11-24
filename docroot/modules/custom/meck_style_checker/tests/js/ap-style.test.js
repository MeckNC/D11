/**
 * @file
 * Unit tests for js/ap-style.js: node --test tests/js/ap-style.test.js
 *
 * The cases live in tests/fixtures/ap-style-cases.json and are also run by
 * PHPUnit (Drupal\Tests\meck_style_checker\Unit\ApStyleTransformTest).
 */
'use strict';

const test = require('node:test');
const assert = require('node:assert');
const path = require('node:path');
const ap = require(path.join(__dirname, '..', '..', 'js', 'ap-style.js'));
const fixture = require(path.join(__dirname, '..', 'fixtures', 'ap-style-cases.json'));

fixture.cases.forEach(([name, input, expected, options]) => {
  test(name, () => {
    assert.strictEqual(ap.transform(input, { year: fixture.year, ...options }), expected);
  });
});

test('Running twice changes nothing more', () => {
  fixture.cases.forEach(([, input, , options]) => {
    const once = ap.transform(input, { year: fixture.year, ...options });
    assert.strictEqual(ap.transform(once, { year: fixture.year, ...options }), once);
  });
});

test('Edits never overlap and never touch U+FFFC objects', () => {
  const input = 'Fri. ￼ Nov. 21st, 2026 ￼ 9:00 AM';
  const edits = ap.edits(input, { year: 2026 });
  let pos = 0;
  edits.forEach((e) => {
    assert.ok(e.start >= pos);
    assert.ok(!input.slice(e.start, e.end).includes('￼'));
    pos = e.end;
  });
  assert.strictEqual(ap.transform(input, { year: 2026 }), 'Friday ￼ Nov. 21 ￼ 9 a.m.');
});

test('apTime matches ApDate::minutes() for every minute', () => {
  for (let m = 0; m < 1440; m++) {
    const h = Math.floor(m / 60);
    const mm = m % 60;
    let want;
    if (m === 0) {
      want = 'midnight';
    }
    else if (m === 720) {
      want = 'noon';
    }
    else {
      want = String(h % 12 || 12) + (mm ? ':' + String(mm).padStart(2, '0') : '') + (h < 12 ? ' a.m.' : ' p.m.');
    }
    assert.strictEqual(ap.apTime(h, mm), want);
  }
});
