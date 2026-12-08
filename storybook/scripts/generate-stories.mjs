/**
 * Writes one story file per Meck component from the fixtures, which hold
 * the HTML, CSS and JavaScript Drupal rendered on MEO Stage
 * (fixtures/README.md says how to refresh them).
 */
import { readFileSync, writeFileSync, mkdirSync, rmSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const read = (name) => JSON.parse(readFileSync(join(root, 'fixtures', name), 'utf8'));
const blocks = read('blocks.json');
const templates = read('templates.json');
const out = join(root, 'stories', 'generated');
rmSync(out, { recursive: true, force: true });
mkdirSync(join(out, 'components'), { recursive: true });
mkdirSync(join(out, 'building-blocks'), { recursive: true });

// CSS and JavaScript every sample shares: the theme's own (kept loaded).
const samples = [...Object.values(blocks).flatMap((b) => b.samples), ...Object.values(templates)];
// Generated palette, typography and button CSS (public://) are copied into
// static/meck and loaded by preview-head.html.
const files = (s, key) => (s[key] || []).filter((p) => !p.startsWith('public://'));
const common = (key) => samples.reduce((acc, s) => acc.filter((p) => files(s, key).includes(p)), files(samples[0], key));
const base = { css: common('css'), js: common('js') };
writeFileSync(join(out, 'base.json'), `${JSON.stringify(base, null, 1)}\n`);
const own = (list, key) => (list || []).filter((p) => !p.startsWith('public://') && !base[key].includes(p));

const clean = (label) => {
  const text = String(label).replace(/^Meck\s+/i, '').replace(/\s*\(.*?\)\s*$/, '').trim() || String(label);
  return text[0].toUpperCase() + text.slice(1);
};
const ident = (text, used) => {
  let id = String(text).replace(/[^A-Za-z0-9]+(.)?/g, (m, c) => (c ? c.toUpperCase() : '')).replace(/^[^A-Za-z]+/, '') || 'Sample';
  id = id[0].toUpperCase() + id.slice(1);
  let n = id;
  for (let i = 2; used.has(n); i++) n = `${id}${i}`;
  used.add(n);
  return n;
};
const siteName = (site) => (site.length <= 4 ? site.toUpperCase() : site[0].toUpperCase() + site.slice(1));
const file = (text) => String(text).toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
const titles = new Set();
const title = (group, label) => {
  let t = `${group}/${label}`;
  for (let i = 2; titles.has(t); i++) t = `${group}/${label} ${i}`;
  titles.add(t);
  return t;
};

let count = 0;
for (const [id, block] of Object.entries(blocks).sort((a, b) => clean(a[1].label).localeCompare(clean(b[1].label)))) {
  const used = new Set();
  const label = clean(block.label);
  let js = `import data from '../../../fixtures/blocks.json';\nimport { sample } from '../../render.js';\n\n`;
  js += `const block = data[${JSON.stringify(id)}];\n\n`;
  js += `export default {\n  title: ${JSON.stringify(title('Components', label))},\n  parameters: { docs: { description: { component: ${JSON.stringify(`Layout Builder block \`${id}\` (module ${block.provider}). Each story is a real block from a Stage page, as Drupal renders it.`)} } } },\n};\n\n`;
  block.samples.forEach((s, i) => {
    const name = ident(s.site, used);
    js += `export const ${name} = {\n  name: ${JSON.stringify(`${siteName(s.site)} · ${s.page}`)},\n  render: () => sample(block.samples[${i}]),\n  parameters: { meck: { css: ${JSON.stringify(own(s.css, 'css'))}, js: ${JSON.stringify(own(s.js, 'js'))}, settings: block.samples[${i}].settings } },\n};\n\n`;
    count++;
  });
  writeFileSync(join(out, 'components', `${file(id)}.stories.js`), js);
}

for (const [id, t] of Object.entries(templates).sort((a, b) => clean(a[1].name).localeCompare(clean(b[1].name)))) {
  const label = clean(t.name.replace(/^Meck content \/ /i, ''));
  let js = `import data from '../../../fixtures/templates.json';\nimport { sample } from '../../render.js';\n\n`;
  js += `const t = data[${JSON.stringify(id)}];\n\n`;
  js += `export default {\n  title: ${JSON.stringify(title('Building blocks', label))},\n  parameters: { docs: { description: { component: ${JSON.stringify(`Single Directory Component \`${id}\`${t.description ? `: ${t.description}` : ''}. Rendered with the example values in its component.yml.`)} } } },\n};\n\n`;
  js += `export const Example = {\n  render: () => sample(t),\n  parameters: { meck: { css: ${JSON.stringify(own(t.css, 'css'))}, js: ${JSON.stringify(own(t.js, 'js'))}, settings: t.settings } },\n};\n`;
  writeFileSync(join(out, 'building-blocks', `${file(id)}.stories.js`), js);
  count++;
}

console.log(`Wrote ${count} stories (${Object.keys(blocks).length} components, ${Object.keys(templates).length} building blocks).`);
