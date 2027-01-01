// Pictures of a live site's published pages, for the move to Canvas
// (Jan. 1, 2027). Opens each page as a visitor would; changes nothing.
import { chromium } from 'playwright';
import { readFileSync, mkdirSync, writeFileSync } from 'fs';
import { inflateRawSync } from 'zlib';

const [, , site, file, out] = process.argv;
const base = `https://${site}-mecklenburgmeoprod.prod.acquia-sites.com`;
mkdirSync(out, { recursive: true });
const cut = Date.parse('2026-07-01T04:00:00Z') / 1000;
const pages = readFileSync(file, 'utf8').split('\n').filter((l) => l.startsWith('EX '))
  .map((l) => JSON.parse(inflateRawSync(Buffer.from(l.slice(3), 'base64'))))
  .filter((d) => d.kind === 'node' && d.status && (!['news', 'event'].includes(d.type) || d.created >= cut));
const browser = await chromium.launch();
const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 }, reducedMotion: 'reduce' });
const log = [];
for (const p of pages) {
  const page = await ctx.newPage();
  try {
    const r = await page.goto(base + p.alias, { waitUntil: 'load', timeout: 45000 });
    await page.waitForTimeout(1500);
    // Loads pictures that wait for a scroll.
    await page.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight && y < 20000; y += 800) { scrollTo(0, y); await new Promise((f) => setTimeout(f, 80)); } scrollTo(0, 0); });
    await page.waitForTimeout(500);
    const main = await page.evaluate(() => { const m = document.querySelector('main') || document.body; return m.innerText.slice(0, 200000); });
    writeFileSync(`${out}/${p.nid}.txt`, main);
    await page.screenshot({ path: `${out}/${p.nid}.jpg`, type: 'jpeg', quality: 72, fullPage: true });
    log.push([p.nid, r.status(), page.url().replace(base, ''), (await page.title()).slice(0, 80)].join('\t'));
  } catch (e) { log.push([p.nid, 'ERROR', p.alias, String(e.message).split('\n')[0]].join('\t')); }
  await page.close();
}
writeFileSync(`${out}/log.txt`, log.join('\n') + '\n');
console.log(log.join('\n'));
await browser.close();
