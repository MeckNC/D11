// node tests/js/widget.test.mjs — tiny DOM stub, no dependencies.
import { readFileSync } from 'node:fs';
import assert from 'node:assert/strict';
const src = readFileSync(new URL('../../js/meck-air-quality.js', import.meta.url), 'utf8');

function el(url) {
  const doc = { activeElement: null };
  const body = { innerHTML: '<div>old</div>', contains: (x) => x === body.focusChild, focusChild: {} };
  return { attrs: { 'data-maq-refresh': url }, ownerDocument: doc, body,
    getAttribute(n) { return this.attrs[n]; }, querySelector(sel) { return sel === '[data-maq-body]' ? body : null; } };
}
const sections = [el('/meck-air-quality/panel/2'), el('/meck-air-quality/panel/2'), el('/meck-air-quality/panel/3'), el('//evil.example/x')];
const seen = new WeakSet();
const once = (id, sel, ctx) => ctx.filter((s) => !seen.has(s) && seen.add(s));
const Drupal = { behaviors: {} };
new Function('Drupal', 'once', 'window', src)(Drupal, once, {});
const calls = [];
Drupal.meckAirQuality.fetch = async (u) => { calls.push(u); return { ok: true, json: async () => ({ html: `<div>new ${u}</div>` }) }; };

let failed = 0; const test = async (n, f) => { try { await f(); console.log('ok  ', n); } catch (e) { failed++; console.log('FAIL', n, e.message); } };
await test('one request per distinct URL; protocol-relative URL ignored', async () => {
  Drupal.behaviors.meckAirQuality.attach(sections);
  Drupal.behaviors.meckAirQuality.attach(sections); // re-attach is a no-op
  await new Promise((r) => setTimeout(r, 10));
  assert.deepEqual(calls.sort(), ['/meck-air-quality/panel/2', '/meck-air-quality/panel/3']);
});
await test('every instance updated independently', () => {
  assert.equal(sections[0].body.innerHTML, '<div>new /meck-air-quality/panel/2</div>');
  assert.equal(sections[1].body.innerHTML, '<div>new /meck-air-quality/panel/2</div>');
  assert.equal(sections[2].body.innerHTML, '<div>new /meck-air-quality/panel/3</div>');
  assert.equal(sections[3].body.innerHTML, '<div>old</div>');
});
await test('does not replace while focus is inside, nor on bad payloads', () => {
  const s = el('/x'); s.ownerDocument.activeElement = s.body.focusChild;
  assert.equal(Drupal.meckAirQuality.apply(s, { html: '<p>n</p>' }), false);
  const s2 = el('/x');
  for (const bad of [null, {}, { html: 5 }, { html: '' }]) assert.equal(Drupal.meckAirQuality.apply(s2, bad), false);
  assert.equal(s2.body.innerHTML, '<div>old</div>');
});
await test('network error leaves server markup intact', async () => {
  Drupal.meckAirQuality.fetch = async () => { throw new Error('offline'); };
  const s = el('/meck-air-quality/panel/4');
  Drupal.behaviors.meckAirQuality.attach([s]);
  await new Promise((r) => setTimeout(r, 10));
  assert.equal(s.body.innerHTML, '<div>old</div>');
});
console.log(failed ? `${failed} failed` : 'all JS tests passed'); process.exit(failed ? 1 : 0);
