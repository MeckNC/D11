import fs from 'node:fs';import assert from 'node:assert/strict';
const { chromium } = await import(process.env.PLAYWRIGHT_MODULE || 'playwright');
const [base,fixtureFile]=process.argv.slice(2);const f=JSON.parse(fs.readFileSync(fixtureFile));const browser=await chromium.launch({executablePath:process.env.BROWSER_PATH || '/opt/google/chrome/chrome',headless:true,args:['--no-sandbox']});
const ctx=await browser.newContext({viewport:{width:1280,height:900}});const page=await ctx.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
await ctx.addInitScript(()=>{
 window.__pmTest={maps:[],markers:[],popups:[],cleared:0,addedListeners:0,removedListeners:0};
 class GMap { constructor(el,options){this.el=el;this.options=options;this.fitCount=0;window.__pmTest.maps.push(this);} fitBounds(){this.fitCount++;} panTo(p){this.pan=p;} setCenter(p){this.pan=p;} setZoom(z){this.zoom=z;} }
 class Marker extends HTMLElement { addEventListener(...args){window.__pmTest.addedListeners++;return super.addEventListener(...args);} removeEventListener(...args){window.__pmTest.removedListeners++;return super.removeEventListener(...args);} constructor(options){super();Object.assign(this,options);window.__pmTest.markers.push(this);options.map.el.append(this);} }
 customElements.define('synthetic-google-marker',Marker);
 class InfoWindow {addListener(){return {remove(){}};} constructor(){window.__pmTest.popups.push(this);} setOptions(options){this.labelOptions=options;} setContent(node){this.node=node;} open(options){this.options=options;} close(){this.closed=true;} }
 window.google={maps:{importLibrary:async()=>({}),Map:GMap,marker:{AdvancedMarkerElement:Marker},InfoWindow,LatLngBounds:class{extend(){}},event:{clearInstanceListeners(){window.__pmTest.cleared++;}}}};
});
// Test-only credential substitution in HTML. Never modifies production JS or calls Google.
await ctx.route('**/*',async route=>{
 const req=route.request();
 if(req.url().includes('googleapis.com'))return route.abort();
 if(req.resourceType()==='document' && new URL(req.url()).origin===base){const response=await route.fetch();let body=await response.text();body=body.replace(/(<script type="application\/json" data-drupal-selector="drupal-settings-json">)([\s\S]*?)(<\/script>)/,(_,a,json,c)=>{const settings=JSON.parse(json);if(settings.propertyMap){settings.propertyMap.browserKey='TEST-ONLY-INVALID';settings.propertyMap.mapId='TEST-ONLY-ID';}return a+JSON.stringify(settings).replace(/</g,'\\u003c')+c;});return route.fulfill({response,body});}
 return route.continue();
});
await page.goto(base+'/node/'+f.node);await page.waitForFunction(()=>window.__pmTest.markers.length===20);
const root=page.locator('.property-map').first();
assert.equal(await root.locator('.property-map__legend li').count(),2,'category symbols and legend');
const show=root.locator('.property-map__show').first();await show.focus();await page.keyboard.press('Enter');
assert.equal(await root.locator('.is-selected').count(),1,'list selects marker and row');
assert.ok(await page.evaluate(()=>window.__pmTest.maps[0].pan),'list selection pans map');
await page.evaluate(()=>{window.__beforeFocus=document.activeElement;window.__beforeScroll=scrollY;window.__pmTest.markers[1].dispatchEvent(new Event('gmp-click'));});
assert.ok(await page.evaluate(()=>document.activeElement===window.__beforeFocus && scrollY===window.__beforeScroll),'marker selection does not steal focus or scroll');
assert.equal(await root.locator('.is-selected').getAttribute('data-name'),'Synthetic test 01','marker selects correct row');
assert.ok(await page.evaluate(()=>window.__pmTest.popups[0].options.shouldFocus===false),'popup does not steal focus');
const fits=await page.evaluate(()=>window.__pmTest.maps[0].fitCount);await root.locator('.property-map__next').focus();await root.locator('.property-map__next').click();await page.waitForFunction(()=>document.querySelector('.property-map__list').children.length===20);
assert.equal(await page.evaluate(()=>window.__pmTest.maps[0].fitCount),fits,'append preserves map viewport');
assert.equal(await root.locator('.property-map__card[data-lat]').count(),20,'new markers for appended coordinates');
assert.equal(await page.evaluate(()=>window.__pmTest.markers.filter(m=>m.map===window.__pmTest.maps[0]).length),20,'no duplicate markers');
assert.equal(await page.evaluate(()=>document.activeElement.dataset.name),'Synthetic test 10','1.1.6: focus moves to the first newly loaded location');
assert.equal(await root.locator('.property-map__previous').count(),0,'1.1.6: no Previous page after Load more');
await root.locator('.property-map__clear').click();await page.waitForFunction(()=>document.querySelector('.property-map__list').children.length===10);
let fail=true;await ctx.route('**/node/*',async route=>{if(route.request().headers()['x-requested-with'] && fail){fail=false;return route.abort('failed');}return route.fallback();});
await root.locator('.property-map__next').click();await root.locator('.property-map__error').waitFor({state:'visible'});assert.equal(await root.locator('.property-map__card').count(),10,'failure preserves list');await root.locator('.property-map__next').click();await page.waitForFunction(()=>document.querySelector('.property-map__list').children.length===20);
await ctx.unroute('**/node/*');
await ctx.route('**/node/*',async route=>{if(route.request().headers()['x-requested-with'] && route.request().url().includes('absent'))await new Promise(r=>setTimeout(r,500));return route.fallback();});
await root.locator('input[type=search]').fill('absent');await root.locator('button[type=submit]').click();await root.locator('input[type=search]').fill('needle');await root.locator('button[type=submit]').click();await page.waitForFunction(()=>document.querySelector('.property-map__list').children.length===1);await page.waitForTimeout(700);assert.match(await root.locator('.property-map__summary').innerText(),/1 of 1/,'stale response cannot overwrite latest filter');
assert.equal(await root.locator('.property-map__card').getAttribute('data-name'),'Synthetic test 22','latest filter wins');
// Detach lifecycle explicitly exercised as Drupal does before AJAX replacement.
await page.evaluate(()=>Drupal.behaviors.propertyMap.detach(document.querySelector('.property-map'),drupalSettings,'unload'));
assert.equal(await page.evaluate(()=>window.__pmTest.markers.filter(m=>m.map===window.__pmTest.maps[0]).length),0,'root-context detach removes first map');
await page.evaluate(()=>Drupal.behaviors.propertyMap.detach(document,drupalSettings,'unload'));assert.equal(await page.evaluate(()=>window.__pmTest.markers.filter(m=>m.map).length),0,'detach removes map references');
assert.equal(await page.evaluate(()=>window.__pmTest.addedListeners),await page.evaluate(()=>window.__pmTest.removedListeners),'DOM marker listeners removed');
assert.deepEqual(errors,[]);await ctx.close();await browser.close();console.log('PASS mocked map sync/legend/selection/viewport/focus/cleanup, AJAX failure retry and stale abort');
