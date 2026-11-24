// Disposable local Drupal tests only. Google is a deliberately synthetic API contract.
import fs from 'node:fs';
import assert from 'node:assert/strict';
const {chromium} = await import(process.env.PLAYWRIGHT_MODULE || 'playwright');
const [base, fixture, output] = process.argv.slice(2), f = JSON.parse(fs.readFileSync(fixture));
const browser = await chromium.launch({executablePath:process.env.BROWSER_PATH || '/opt/google/chrome/chrome',headless:true,args:['--no-sandbox']});
const ctx = await browser.newContext({viewport:{width:1280,height:900}}), p = await ctx.newPage(), checks = [], measurements = {}, errors = [];
p.setDefaultTimeout(5000);
p.on('pageerror', e => errors.push(e.message));
async function check(label, fn) {try {await fn(); checks.push({label,pass:true});console.log('PASS '+label);}catch(e){checks.push({label,pass:false,error:e.message});console.log('FAIL '+label+': '+e.message);}}
await ctx.addInitScript(() => {
 window.__compact = {maps:[],markers:[],popups:[]};
 class Map {constructor(el,opts){this.el=el;this.options=opts;window.__compact.maps.push(this);}fitBounds(){}panTo(v){this.pan=v;}setCenter(){}setZoom(){}}
 class Marker extends HTMLElement {constructor(opts){super();Object.assign(this,opts);window.__compact.markers.push(this);opts.map.el.append(this);}}
 customElements.define('compact-test-marker',Marker);
 class InfoWindow {addListener(){return {remove(){}};}constructor(){window.__compact.popups.push(this);}setOptions(opts){this.opts=opts;}setContent(content){this.content=content;}open(opts){this.openOpts=opts;this.openCount=(this.openCount||0)+1;}close(){this.closed=true;}}
 window.google={maps:{importLibrary:async()=>({}),Map,marker:{AdvancedMarkerElement:Marker},InfoWindow,LatLngBounds:class{extend(){}},event:{clearInstanceListeners(){}}}};
 // A window-bubble observer prevents external fixture navigation AFTER the root's
 // handler has run: it cannot conceal accidental title-link selection by that handler.
 window.addEventListener('click', e=>{if(e.target.closest('.property-map__name a')){window.__detailClicks=(window.__detailClicks||0)+1;e.preventDefault();}});
});
await ctx.route('**/*', async route => {
 const req=route.request(); if(new URL(req.url()).origin!==base) return route.abort();
 if(req.resourceType()==='document') {const r=await route.fetch();let body=await r.text();body=body.replace(/(<script type="application\/json" data-drupal-selector="drupal-settings-json">)([\s\S]*?)(<\/script>)/,(_,a,json,c)=>{const s=JSON.parse(json);if(s.propertyMap){s.propertyMap.browserKey='TEST-ONLY-INVALID';s.propertyMap.mapId='TEST-ONLY-ID';}return a+JSON.stringify(s).replace(/</g,'\\u003c')+c;});return route.fulfill({response:r,body});}
 return route.continue();
});
const firstRoot=()=>p.locator('.property-map').first();
const selected=()=>firstRoot().locator('.is-selected').getAttribute('data-name');
try {
 await p.goto(base+'/node/'+f.node);await p.waitForFunction(()=>window.__compact.markers.length===20);
 const root=firstRoot(), cards=root.locator('.property-map__card'), first=cards.nth(0), second=cards.nth(1), third=cards.nth(2), action=first.locator('.property-map__show');
 await check('native sibling action and exact location name; no nested interactive roles',async()=>{
  assert.ok(await action.evaluate(e=>e.parentElement.matches('li.property-map__card')),'native action must be direct card sibling');
  assert.equal((await action.innerText()).trim(),'Show Synthetic test 00 on map');assert.equal(await first.getByRole('button',{name:'Show Synthetic test 00 on map',exact:true}).count(),1);
  assert.equal(await cards.locator('button a,button button,[role=button] a,a button').count(),0);
  assert.equal(await first.getAttribute('role'),null);assert.equal(await action.getAttribute('aria-pressed'),null);
  assert.ok(await action.evaluate(e=>{const s=getComputedStyle(e),r=e.getBoundingClientRect(),c=e.parentElement.getBoundingClientRect();return s.position==='absolute'&&Math.abs(r.width-c.width)<=2&&Math.abs(r.height-c.height)<=2;}),'native action stretches across card');
 });
 await check('title then full description then address with compact approved computed styling',async()=>{
  assert.ok(await first.evaluate(c=>{const h=c.querySelector('.property-map__name'),d=c.querySelector('.property-map__description');return d&&h.nextElementSibling===d&&d.nextElementSibling.matches('.property-map__address');}));
  const s=await first.evaluate(c=>{const s=getComputedStyle(c),t=getComputedStyle(c.querySelector('.property-map__name')),d=getComputedStyle(c.querySelector('.property-map__description'));return {radius:s.borderTopLeftRadius,padding:s.paddingLeft,gap:s.marginBottom,shadow:s.boxShadow,titleFont:t.fontFamily,titleWeight:t.fontWeight,descriptionFont:d.fontSize,descriptionLine:d.lineHeight};});measurements.styles=s;
  assert.equal(s.radius,'12px');assert.equal(s.padding,'12px');assert.equal(s.gap,'8px');assert.notEqual(s.shadow,'none');assert.equal(s.descriptionFont,'16px');assert.equal(s.descriptionLine,'22px');assert.equal(s.titleWeight,'700');assert.match(s.titleFont,/Lato|sans-serif/);
 });
 await check('all category trims consume same existing token as card, marker and legend badge colors',async()=>{
  const data=await root.evaluate(r=>[...r.querySelectorAll('.property-map__card')].map(c=>{const s=getComputedStyle(c),b=c.querySelector('.property-map__badge'),marker=window.__compact.markers.find(m=>m.map===window.__compact.maps[0]&&m.title.startsWith(c.dataset.name+' – ')),legend=[...r.querySelectorAll('.property-map__legend li')].find(n=>n.textContent.includes(c.dataset.categoryLabel));return {token:s.getPropertyValue('--pm-category').trim(),trim:s.backgroundImage,trimWidth:s.borderTopWidth,trimColor:s.borderTopColor,badge:getComputedStyle(b).backgroundColor,marker:marker&&getComputedStyle(marker.firstChild).backgroundColor,legend:legend&&getComputedStyle(legend.querySelector('.property-map__badge')).backgroundColor,symbol:b.textContent.trim(),category:c.dataset.categoryLabel};}));measurements.colors=data;
  for(const c of data){assert.ok(c.token,'one defined category token');assert.equal(c.trimWidth,'6px');assert.equal(c.trimColor,c.badge,'trim and badge resolve to identical RGB');assert.equal(c.badge,c.marker);assert.equal(c.badge,c.legend);assert.match(c.symbol,/^[1-6]$/);assert.ok(c.category);}
 });
 await check('native Tab order: card action then independent title; focus alone does not select',async()=>{
  assert.equal(await root.locator('.is-selected').count(),0);await action.focus();await p.keyboard.press('Shift+Tab');await p.keyboard.press('Tab');assert.ok(await action.evaluate(e=>e===document.activeElement));await p.keyboard.press('Tab');assert.ok(await first.locator('.property-map__name a').evaluate(e=>e===document.activeElement));assert.equal(await root.locator('.is-selected').count(),0);
 });
 await check('native Enter selects current location and exposes current/status, not toggle semantics',async()=>{
  await action.focus();await p.keyboard.press('Enter');assert.equal(await selected(),'Synthetic test 00');assert.equal(await action.getAttribute('aria-current'),'location');assert.equal(await action.getAttribute('aria-pressed'),null);assert.match(await first.locator('.property-map__selected').innerText(),/Selected on map/);
  assert.ok(await action.evaluate(e=>document.getElementById(e.getAttribute('aria-describedby'))?.textContent.includes('Selected on map')));await p.keyboard.press('Enter');assert.equal(await selected(),'Synthetic test 00');assert.equal(await root.locator('[aria-current=location]').count(),1);assert.ok(await p.evaluate(()=>window.__compact.popups[0].openOpts.shouldFocus===false&&window.__compact.maps[0].pan));
 });
 await check('native Space selects on key release, not focus/key-down, and does not scroll',async()=>{
  const b=second.locator('.property-map__show');await b.focus();const before=await selected(),y=await p.evaluate(()=>scrollY);await p.keyboard.down('Space');assert.equal(await selected(),before);await p.keyboard.up('Space');assert.equal(await selected(),'Synthetic test 01');assert.equal(await p.evaluate(()=>scrollY),y);assert.equal(await action.getAttribute('aria-current'),null);assert.ok(await first.locator('.property-map__selected').isHidden());
 });
 await check('native title pointer and Enter activation never select pin or open popup',async()=>{
  const title=first.locator('.property-map__name a'),before=await selected(),pop=await p.evaluate(()=>window.__compact.popups[0].openCount);await title.click();await title.focus();await p.keyboard.press('Enter');assert.equal(await selected(),before);assert.equal(await p.evaluate(()=>window.__compact.popups[0].openCount),pop);assert.equal(await p.evaluate(()=>window.__detailClicks),2);
 });
 await check('real pointer clicks on description and card padding select correct pin',async()=>{
  await first.locator('.property-map__description').click();assert.equal(await selected(),'Synthetic test 00');await second.click({position:{x:4,y:10}});assert.equal(await selected(),'Synthetic test 01');
 });
 await check('modified/non-primary pointer activation does not select another pin',async()=>{
  const before=await selected();await first.locator('.property-map__description').click({modifiers:['Control']});await first.locator('.property-map__description').click({button:'right'});await p.keyboard.press('Escape');assert.equal(await selected(),before);
 });
 await check('real text drag remains selectable and does not trigger pin selection',async()=>{
  const d=first.locator('.property-map__description');await d.scrollIntoViewIfNeeded();const r=await d.evaluate(e=>{const range=document.createRange();range.setStart(e.firstChild,0);range.setEnd(e.firstChild,12);const r=range.getBoundingClientRect();return{x:r.x,y:r.y,w:r.width,h:r.height};});const before=await selected();await p.mouse.move(r.x+1,r.y+r.h/2);await p.mouse.down();await p.mouse.move(r.x+r.w-1,r.y+r.h/2,{steps:12});await p.mouse.up();assert.ok(await p.evaluate(()=>window.getSelection().toString().length>0),'actual selectable text');assert.equal(await selected(),before);await p.evaluate(()=>getSelection().removeAllRanges());
 });
 await check('optional single image keeps an accessible alternative and its pointer click selects the card',async()=>{
  await first.evaluate(c=>{const i=document.createElement('img');i.className='property-map__image';i.alt='Synthetic neutral image alternative';i.width=160;i.height=120;i.src='data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="160" height="120"%3E%3Crect width="160" height="120" fill="%23eee"/%3E%3C/svg%3E';c.insertBefore(i,c.querySelector('.property-map__details'));});
  try{const image=first.getByRole('img',{name:'Synthetic neutral image alternative',exact:true});assert.equal(await image.count(),1);await image.click();assert.equal(await selected(),'Synthetic test 00');}finally{await first.locator('img').evaluate(e=>e.remove());}
 });
 await check('marker-to-card sync preserves focus/scroll and clears previous current state',async()=>{
  await third.locator('.property-map__show').focus();await p.evaluate(()=>{window.__focus=document.activeElement;window.__scroll=scrollY;window.__compact.markers[0].dispatchEvent(new Event('gmp-click'));});assert.equal(await selected(),'Synthetic test 00');assert.ok(await p.evaluate(()=>document.activeElement===window.__focus&&scrollY===window.__scroll));assert.equal(await action.getAttribute('aria-current'),'location');
 });
 await check('focus ring is blue3px outside card, fully in viewport and distinct from selection',async()=>{
  await third.locator('.property-map__show').focus();await p.keyboard.press('Shift+Tab');await p.keyboard.press('Tab');const diag=await third.locator('.property-map__show').evaluate(e=>{const s=getComputedStyle(e),r=e.getBoundingClientRect();return {width:s.outlineWidth,color:s.outlineColor,offset:s.outlineOffset,visible:e.matches(':focus-visible'),top:r.top,bottom:r.bottom,height:innerHeight};});measurements.focus=diag;assert.equal(diag.width,'3px');assert.equal(diag.color,'rgb(26, 68, 128)');assert.equal(diag.offset,'3px');assert.ok(diag.visible&&diag.top>=6&&diag.bottom<=diag.height-6);assert.equal(await selected(),'Synthetic test 00');
 });
 if(output){const boxes=await cards.evaluateAll(es=>es.slice(0,3).map(e=>{const r=e.getBoundingClientRect();return{x:r.x,y:r.y,width:r.width,height:r.height};}));measurements.screenshotBoxes=boxes;await p.screenshot({fullPage:true,path:output.replace(/\.json$/,'-rendered.png'),clip:{x:Math.floor(boxes[0].x-7),y:Math.floor(boxes[0].y+await p.evaluate(()=>scrollY)-7),width:Math.ceil(boxes[0].width+14),height:Math.ceil(boxes[2].y+boxes[2].height-boxes[0].y+14)}});}
 await check('native title and card actions have24px squares excluding the independent link',async()=>{
  const sizes=await root.locator('.property-map__card').evaluateAll(cs=>cs.flatMap(c=>[...c.querySelectorAll('button:not([hidden]),a')].map(e=>{const r=e.getBoundingClientRect();return {tag:e.tagName,w:r.width,h:r.height};})));measurements.targets=sizes;assert.ok(sizes.every(s=>s.w>=24&&s.h>=24),JSON.stringify(sizes));
  const square=await first.evaluate(c=>{const r=c.getBoundingClientRect(),x=r.x+20,y=r.y+8;return [0,12,23].every(dx=>[0,12,23].every(dy=>{const e=document.elementFromPoint(x+dx,y+dy);return e?.closest('.property-map__card')===c&&!e.closest('a,input,select,textarea');}));});assert.ok(square,'24px square within card action excluding title or other controls');
 });
 await check('short title link still has its own24px square, independent of card action',async()=>{
  const link=first.locator('.property-map__name a'),before=await link.textContent();try{await link.evaluate(e=>e.textContent='A');const r=await link.boundingBox();assert.ok(r.width>=24&&r.height>=24,JSON.stringify(r));}finally{await link.evaluate((e,t)=>e.textContent=t,before);}
 });
 await check('polite atomic status, singular current location, names and unique multi-instance references',async()=>{
  assert.equal(await root.locator('.property-map__status').getAttribute('role'),'status');assert.equal(await root.locator('.property-map__status').getAttribute('aria-live'),'polite');assert.equal(await root.locator('.property-map__status').getAttribute('aria-atomic'),'true');assert.match(await root.locator('.property-map__status').textContent(),/Synthetic test 00.*Not a real address 0/);assert.ok(await p.locator('.property-map').evaluateAll(roots=>{const ids=roots.flatMap(r=>[r.id,...[...r.querySelectorAll('[id]')].map(e=>e.id)]);return ids.length===new Set(ids).size&&roots.every(r=>[...r.querySelectorAll('[aria-describedby]')].every(e=>e.getAttribute('aria-describedby').split(/\s+/).every(id=>document.getElementById(id))));}));
 });
 await check('axe WCAG2.2AA on actual enhanced selected/focused cards (mock Google excluded)',async()=>{
  await p.addScriptTag({path:process.env.AXE_PATH||'/workspace/property-map-100/test-tools/node_modules/axe-core/axe.min.js'});const result=await p.evaluate(()=>axe.run({include:[['.property-map__list-column']],exclude:[['compact-test-marker']]},{runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']}}));measurements.axe={violations:result.violations,incomplete:result.incomplete.map(r=>({id:r.id,impact:r.impact,nodes:r.nodes.map(n=>({target:n.target,summary:n.failureSummary,checks:n.any.map(c=>({id:c.id,message:c.message,data:c.data}))}))}))};assert.deepEqual(result.violations,[]);assert.equal(result.incomplete.flatMap(r=>r.nodes).filter(n=>n.any.some(c=>c.data?.messageKey==='bgGradient')&&n.target.some(t=>/property-map__description|property-map__address|h3/.test(t))).length,0,'readable card text needs an unambiguous contrast-checkable background');
 });
 await check('AJAX appends enhance new cards; no-coordinate card has no dead focus target; instances independent',async()=>{
  for(const count of [20,23]){await root.locator('.property-map__next').focus();await p.keyboard.press('Enter');await p.waitForFunction(n=>document.querySelector('.property-map__list').children.length===n,count);}
  assert.equal(await root.locator('.property-map__card:not([data-lat])').count(),1);assert.equal(await root.locator('.property-map__card:not([data-lat]) .property-map__show').count(),0);assert.equal(await root.locator('.property-map__show:visible').count(),22);assert.equal(await p.locator('.property-map').nth(1).locator('.property-map__card').count(),10);
  const last=root.locator('.property-map__card').last();await last.locator('.property-map__show').focus();await p.keyboard.press('Enter');assert.equal(await selected(),'Synthetic test 22');assert.equal(await p.locator('.property-map').nth(1).locator('.is-selected').count(),0);assert.equal(await p.evaluate(()=>window.__compact.markers.filter(m=>m.map===window.__compact.maps[0]).length),22);
 });
 await check('late failure removes current state/actions, preserves readable data/details and recovers focus',async()=>{
  await root.locator('.property-map__show').first().focus();await p.evaluate(()=>window.dispatchEvent(new Event('property-map-auth-failure')));assert.equal(await root.locator('.property-map__show:visible').count(),0);assert.equal(await root.locator('.is-selected,[aria-current]').count(),0);assert.equal(await root.locator('.property-map__selected:visible').count(),0);assert.equal(await root.locator('.is-map-ready').count(),0);assert.ok(await root.locator('.property-map__map-status').evaluate(e=>e===document.activeElement));assert.equal(await root.locator('.property-map__card').count(),23);assert.equal(await root.locator('.property-map__name a').count(),23);
  await root.locator('.property-map__clear').click();await p.waitForFunction(()=>document.querySelector('.property-map__list').children.length===10);assert.equal(await root.locator('.property-map__show:visible').count(),0,'later AJAX must not revive failed map actions');
 });
 await check('authored palette contrast meets text/nontext minimums',async()=>{
  const rgb=h=>h.match(/\w\w/g).map(c=>parseInt(c,16)/255).map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4),lum=h=>rgb(h).reduce((s,v,i)=>s+v*[.2126,.7152,.0722][i],0),ratio=(a,b)=>(Math.max(lum(a),lum(b))+.05)/(Math.min(lum(a),lum(b))+.05);
  const pairs=[['body','1b1b1b','ffffff',4.5],['address','5d594d','ffffff',4.5],['title/focus','1a4480','ffffff',4.5],['category','3d4551','eff0f1',4.5],['selected','005f6f','e6f3f5',4.5],...['123a70','236d32','007572','a54600','6b327e','a32e3a'].map((c,i)=>['category pin/trim '+i,'ffffff',c,4.5])];measurements.contrast=pairs.map(([name,a,b,min])=>({name,ratio:ratio(a,b),minimum:min}));assert.ok(measurements.contrast.every(r=>r.ratio>=r.minimum));
  const actual=await root.evaluate(r=>{const css=s=>getComputedStyle(r.querySelector(s)),pair=s=>({foreground:css(s).color,background:css(s).backgroundColor});return {body:css('.property-map__description').color,address:css('.property-map__address').color,title:css('.property-map__name a').color,category:pair('.property-map__category'),selected:pair('.property-map__selected'),check:css('.property-map__selected > span').color,pager:pair('.property-map__next'),pagerBackdropLayer:getComputedStyle(r.querySelector('.property-map__more'),'::before').zIndex};});
  assert.deepEqual(actual,{body:'rgb(27, 27, 27)',address:'rgb(93, 89, 77)',title:'rgb(26, 68, 128)',category:{foreground:'rgb(61, 69, 81)',background:'rgb(239, 240, 241)'},selected:{foreground:'rgb(0, 95, 111)',background:'rgb(230, 243, 245)'},check:'rgb(0, 95, 111)',pager:{foreground:'rgb(255, 255, 255)',background:'rgb(0, 84, 166)'},pagerBackdropLayer:'-1'});measurements.actualContrastStyles=actual;
  measurements.axeIncompleteReview={decorativeCheck:{ratio:ratio('005f6f','e6f3f5'),minimum:3,note:'Decorative redundant check uses selected chip foreground; words supply non-color status.'},twoPagerFlags:{ratio:ratio('ffffff','0054a6'),minimum:4.5,note:'Existing opaque blue link sits above z-index -1 backdrop pseudo element; retained axe incomplete flags, computed/source contrast reviewed.'}};

 });
 await check('320/640/1280 reflow plus200% text/spacing keeps full descriptions/addresses and focus visible',async()=>{
  measurements.reflow=[];
  for(const width of [320,640,1280]){await p.setViewportSize({width,height:1000});await p.goto(base+'/node/'+f.node);await p.waitForFunction(()=>window.__compact.markers.length===20);const r=firstRoot();const full='A complete description with meaningful words and a verylongunbrokenlocationdescription'.repeat(10);await r.locator('.property-map__description').first().evaluate((e,t)=>e.textContent=t,full);await r.locator('.property-map__card').first().evaluate(c=>{const i=document.createElement('img');i.className='property-map__image';i.alt='Synthetic neutral image alternative';i.width=160;i.height=120;i.src='data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="160" height="120"/%3E';c.insertBefore(i,c.querySelector('.property-map__details'));});await r.locator('.property-map__category').first().evaluate(e=>e.append(' Descriptive unbroken category '+ 'longcategory'.repeat(15)));await p.addStyleTag({content:'html{font-size:200%!important}.property-map *{line-height:1.5!important;letter-spacing:.12em!important;word-spacing:.16em!important}.property-map p{margin-bottom:2em!important}'});
   const diag=await r.evaluate(root=>({width:innerWidth,pageWidth:document.documentElement.scrollWidth,rootWidth:root.clientWidth,rootScroll:root.scrollWidth,descriptions:[...root.querySelectorAll('.property-map__description,.property-map__address,.property-map__category')].map(e=>{const s=getComputedStyle(e);return{class:e.className,clientW:e.clientWidth,scrollW:e.scrollWidth,clientH:e.clientHeight,scrollH:e.scrollHeight,clamp:s.webkitLineClamp,overflow:s.overflow};})}));assert.ok(diag.rootScroll<=diag.rootWidth+1&&diag.pageWidth<=width+1,JSON.stringify(diag));assert.ok(diag.descriptions.every(d=>d.scrollH<=d.clientH+1&&d.scrollW<=d.clientW+1&&d.clamp==='none'),JSON.stringify(diag));assert.equal(await r.locator('.property-map__description').first().textContent(),full);measurements.reflow.push(diag);
   const target=r.locator('.property-map__show').nth(1);await target.focus();await p.keyboard.press('Enter');assert.ok(await target.evaluate(e=>{const r=e.getBoundingClientRect();return r.bottom>0&&r.top<innerHeight&&getComputedStyle(e).outlineStyle!=='none';}));
  }
 });
 await check('explicit rejected Google import leaves readable cards and no dead action',async()=>{
  const c=await browser.newContext(),q=await c.newPage();try{
   await c.addInitScript(()=>{window.google={maps:{importLibrary:async()=>{throw new Error('Synthetic map import failure');}}};});
   await c.route('**/*',async route=>{const req=route.request();if(new URL(req.url()).origin!==base)return route.abort();if(req.resourceType()==='document'){const r=await route.fetch();let body=await r.text();body=body.replace(/(<script type="application\/json" data-drupal-selector="drupal-settings-json">)([\s\S]*?)(<\/script>)/,(_,a,j,z)=>{const v=JSON.parse(j);if(v.propertyMap){v.propertyMap.browserKey='TEST-ONLY-INVALID';v.propertyMap.mapId='TEST-ONLY-ID';}return a+JSON.stringify(v).replace(/</g,'\\u003c')+z;});return route.fulfill({response:r,body});}return route.continue();});
   await q.goto(base+'/node/'+f.node);await q.waitForFunction(()=>document.querySelector('.property-map__status')?.textContent.includes('map unavailable'));assert.equal(await q.locator('.property-map__show:visible').count(),0);assert.equal(await q.locator('.property-map__card').count(),20);assert.equal(await q.locator('.is-selected').count(),0);
  }finally{await c.close();}
 });
 await check('missing map configuration leaves zero card actions and independent details/navigation',async()=>{
  const c=await browser.newContext(),q=await c.newPage();try{await c.route('**/*',route=>new URL(route.request().url()).origin===base?route.continue():route.abort());await q.goto(base+'/node/'+f.node);await q.locator('.property-map__map-status').first().waitFor({state:'visible'});assert.equal(await q.locator('.property-map__show:visible').count(),0);assert.equal(await q.locator('.property-map__card').count(),20);assert.equal(await q.locator('.property-map__name a').count(),20);}finally{await c.close();}
 });
 await check('noJS independent title navigation works and no hidden action enters Tab order',async()=>{
  const c=await browser.newContext({javaScriptEnabled:false}),q=await c.newPage();try{await c.route('https://example.org/**',r=>r.fulfill({contentType:'text/html',body:'<h1>Independent synthetic detail destination</h1>'}));await q.goto(base+'/node/'+f.node);const a=q.locator('.property-map__name a').first();assert.equal(await q.locator('.property-map__show:visible').count(),0);await a.focus();await q.keyboard.press('Enter');assert.match(await q.textContent('h1'),/Independent synthetic detail destination/);}finally{await c.close();}
 });
 await check('no unhandled module JavaScript errors',async()=>assert.deepEqual(errors,[]));
}finally{if(output)fs.writeFileSync(output,JSON.stringify({scope:'Local Drupal module; explicit Google API mock, not live Google or legal ADA certification',checks,failed:checks.filter(c=>!c.pass).length,measurements},null,2));await ctx.close();await browser.close();}
assert.equal(checks.filter(c=>!c.pass).length,0,'compact card regression failures');
console.log('PASS '+checks.length+' compact/native/WCAG component checks');
