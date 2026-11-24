// CSS-only regression: real Drupal-rendered module markup + supplied theme stylesheet.
// No live theme installation, Google API or third-party network request is used.
import fs from 'node:fs';
import path from 'node:path';
import assert from 'node:assert/strict';
const { chromium } = await import(process.env.PLAYWRIGHT_MODULE || 'playwright');
const [base, fixtureFile, themeFile, outputDirectory] = process.argv.slice(2);
assert.ok(base && fixtureFile && themeFile, 'Usage: margins.mjs BASE FIXTURES_JSON THEME_CSS [OUTPUT_DIR]');
const fixture = JSON.parse(fs.readFileSync(fixtureFile));
const moduleDirectory = path.resolve(path.dirname(new URL(import.meta.url).pathname), '..');
const moduleCss = fs.readFileSync(path.join(moduleDirectory, 'css/property-map.css'), 'utf8');
const themeCss = fs.readFileSync(themeFile, 'utf8');
const browser = await chromium.launch({ executablePath:process.env.BROWSER_PATH || '/opt/google/chrome/chrome', headless:true, args:['--no-sandbox'] });
const context = await browser.newContext({ javaScriptEnabled:false });
const page = await context.newPage();
const failures = [], results = [];
try {
  // Fetch through Drupal so template changes, IDs and existing real render behavior are exercised.
  await page.goto(base + '/node/' + fixture.node);
  const components = await page.locator('.property-map').evaluateAll(elements => elements.map(element => (element.closest('.property-map-container') || element).outerHTML));
  assert.equal(components.length, 2, 'actual Drupal fixture provides two independent components');
  await page.route('**/*', route => route.abort());
  const reference = '<p class="pm-regression__reference">Synthetic reference content</p>';
  const container = content => '<div class="grid-container"><div class="grid-row grid-gap"><div class="grid-col">' + content + '</div></div></div>';
  const widths = [1920,1600,1400,1399,1171,1024,1023,922,768,767,640,639,625,390,320];
  for (const mode of ['fullwidth','contained','narrow','fallback']) {
    for (const order of mode === 'fallback' ? ['none'] : ['theme-first','theme-last']) {
      for (const width of widths) {
        await page.setViewportSize({ width, height:900 });
        const instances = components.join('');
        const body = mode === 'fullwidth' ? container(reference) + instances
          : mode === 'contained' ? container(reference + instances)
          : mode === 'narrow' ? container('<div class="pm-regression__narrow">' + reference + instances + '</div>')
          : '<div class="pm-regression__fallback">' + reference + '</div>' + instances;
        const styles = order === 'theme-first' ? themeCss + '\n' + moduleCss : order === 'theme-last' ? moduleCss + '\n' + themeCss : moduleCss;
        await page.setContent('<!doctype html><html><head><meta charset="utf-8"><style>' + styles + '</style><style>' +
          'html,body{margin:0!important;padding:0!important;font-size:16px!important;}' +
          '.pm-regression__host{margin:0;min-width:0;}@media(min-width:1024px){.pm-regression__host{margin-left:256px;}}' +
          '.pm-regression__reference{margin:0!important;padding:0!important;}' +
          '.pm-regression__narrow{width:50%;min-width:0;}@media(max-width:767px){.pm-regression__narrow{width:100%;}}' +
          '.pm-regression__fallback{box-sizing:border-box;max-width:87.5rem;margin-inline:auto;padding-inline:1rem;}' +
          '@media(min-width:40em){.pm-regression__fallback{padding-inline:2rem;}}' +
          '@media(min-width:64em){.pm-regression__fallback{padding-inline:4rem;}}' +
          '</style></head><body><main class="pm-regression__host layout--onecol"><div class="layout__region--content">' + body + '</div></main></body></html>');
        const measurement = await page.evaluate(() => {
          const edges = element => { const rect = element.getBoundingClientRect(), style = getComputedStyle(element); return [rect.left + parseFloat(style.paddingLeft), rect.right - parseFloat(style.paddingRight)]; };
          const reference = edges(document.querySelector('.pm-regression__reference'));
          const components = [...document.querySelectorAll('.property-map')].map(element => {
            const list = element.querySelector('.property-map__list-column').getBoundingClientRect();
            const map = element.querySelector('.property-map__map-column').getBoundingClientRect();
            const style = getComputedStyle(element), grid = getComputedStyle(element.querySelector('.property-map__grid'));
            return { edges:edges(element), heading:edges(element.querySelector('.property-map__heading')), grid:edges(element.querySelector('.property-map__grid')), margin:[style.marginBlockStart,style.marginBlockEnd], gap:grid.columnGap, stacked:map.top>=list.bottom, overflow:element.scrollWidth>element.clientWidth+1 };
          });
          return { reference, components, scroll:document.documentElement.scrollWidth, client:document.documentElement.clientWidth, ids:[...document.querySelectorAll('[id]')].map(element => element.id) };
        });
        const label = mode + '/' + order + '/' + width;
        const errors = [];
        for (const [index, item] of measurement.components.entries()) {
          for (const name of ['edges','heading','grid']) {
            const difference = Math.max(...item[name].map((edge, i) => Math.abs(edge - measurement.reference[i])));
            if (difference > 1) errors.push('instance ' + index + ' ' + name + ' differs by ' + difference + 'px');
          }
          if (item.margin.some(margin => margin !== '24px')) errors.push('vertical margins changed: ' + item.margin);
          if (item.gap !== '28px') errors.push('internal gap changed: ' + item.gap);
          if (item.stacked !== (width < 768)) errors.push('mobile/desktop arrangement changed');
          if (item.overflow) errors.push('component overflow');
        }
        if (measurement.scroll > measurement.client) errors.push('page overflow');
        if (new Set(measurement.ids).size !== measurement.ids.length) errors.push('duplicate IDs');
        const result = { case:label, pass:errors.length===0, errors, ...measurement };
        results.push(result);
        if (errors.length) failures.push(result);
        console.log((errors.length ? 'FAIL ' : 'PASS ') + label + ' reference=' + measurement.reference + ' components=' + measurement.components.map(item=>item.edges.join(':')).join(',') + (errors.length ? ' ' + errors.join('; ') : ''));
        if (outputDirectory && mode === 'fullwidth' && order === 'theme-first' && [1920,390].includes(width)) {
          fs.mkdirSync(outputDirectory,{recursive:true});
          await page.screenshot({path:path.join(outputDirectory,'margins-' + width + '.png')});
        }
      }
    }
  }
  if (outputDirectory) fs.writeFileSync(path.join(outputDirectory,'margins-results.json'),JSON.stringify({ passed:results.length-failures.length, failed:failures.length, results },null,2));
} finally { await context.close(); await browser.close(); }
assert.equal(failures.length, 0, failures.length + ' gutter regression cases failed');
console.log('PASS ' + results.length + ' CSS geometry cases: actual Drupal markup, copied theme CSS in both load orders, nested/narrow/multiple instances, fallback and no-JS');
