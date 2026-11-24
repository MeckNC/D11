// Native/no-JS component audit probes; does not exercise Google's UI.
import fs from 'node:fs';import assert from 'node:assert/strict';
const {chromium}=await import(process.env.PLAYWRIGHT_MODULE||'playwright');
const [base,file,out]=process.argv.slice(2),f=JSON.parse(fs.readFileSync(file));
const b=await chromium.launch({executablePath:process.env.BROWSER_PATH||'/opt/google/chrome/chrome',headless:true,args:['--no-sandbox']});const c=await b.newContext({javaScriptEnabled:false}),p=await c.newPage(),evidence=[];
try{
 for(const width of [1280,640,320]){
  await p.setViewportSize({width,height:900});await p.goto(base+'/node/'+f.node);
  const targets=await p.locator('.property-map').first().evaluate(root=>[...root.querySelectorAll('a,button,input:not([type=hidden]),select')].map(e=>{const r=e.getBoundingClientRect();return{label:e.textContent.trim()||e.getAttribute('aria-label')||e.id,x:r.x,y:r.y,w:r.width,h:r.height};}).filter(r=>r.w>0&&r.h>0));
  const bad=[];
  for(let i=0;i<targets.length;i++){
   const a=targets[i];if(a.w>=24&&a.h>=24)continue;
   const ax=a.x+a.w/2,ay=a.y+a.h/2;
   for(let j=0;j<targets.length;j++){
    if(i===j)continue;const z=targets[j];let distance;
    if(z.w<24||z.h<24)distance=Math.hypot(ax-z.x-z.w/2,ay-z.y-z.h/2)-12;
    else distance=Math.hypot(ax-Math.max(z.x,Math.min(ax,z.x+z.w)),ay-Math.max(z.y,Math.min(ay,z.y+z.h)));
    if(distance<12-.01)bad.push({a,z,distance});
   }
  }
  assert.deepEqual(bad,[],'24px targets or spacing-equivalent at '+width);
  const root=p.locator('.property-map').first();assert.ok(await root.evaluate(e=>e.scrollWidth<=e.clientWidth+1));
  await root.locator('input[type=search]').focus();let count=0;
  for(let n=0;n<35;n++){
   const focused=await p.evaluate(()=>{const e=document.activeElement,r=e.getBoundingClientRect();return{inside:!!e.closest('.property-map'),instance:e.closest('.property-map')?.id,rect:[r.top,r.bottom],height:innerHeight,outline:getComputedStyle(e).outlineStyle};});
   if(!focused.inside||focused.instance!==await root.getAttribute('id'))break;
   assert.ok(focused.rect[1]>0&&focused.rect[0]<focused.height,'native focused control is in viewport');
   // First .focus() is programmatic; subsequent Tab presses are focus-visible.
   if(n>0)assert.notEqual(focused.outline,'none','keyboard focus has an indicator');
   count++;await p.keyboard.press('Tab');
  }
  assert.ok(count>5&&count<35,'Tab exits directory without a module-owned trap');
  await root.locator('.property-map__skip').focus();await p.keyboard.press('Enter');
  assert.match(await p.evaluate(()=>document.activeElement.textContent),/End of map/);await p.keyboard.press('Tab');
  assert.ok(await p.locator('.property-map').nth(1).locator('input[type=search]').evaluate(e=>e===document.activeElement),'skip target continues to next instance');
  evidence.push({width,nativeTargets:targets.length,tabStops:count,targetSizeOrSpacing:true,reflow:true,skipAndExit:true});
 }
 await p.goto(base+'/node/'+f.node);const ids=new Set(),ranges=[];
 for(let page=0;page<3;page++){
  const root=p.locator('.property-map').first();const rows=await root.locator('.property-map__card').evaluateAll(es=>es.map(e=>e.dataset.location));rows.forEach(id=>ids.add(id));ranges.push(await root.locator('.property-map__summary').innerText());
  assert.equal(await p.locator('.property-map').nth(1).locator('.property-map__card').count(),10,'other no-JS instance remains independent');
  if(page<2)await root.locator('.property-map__next').click();else assert.equal(await root.locator('.property-map__next').count(),0);
 }
 assert.equal(ids.size,23,'all authorized records reachable without JS/map');assert.match(ranges[2],/21–23 of 23/);
 if(out)fs.writeFileSync(out,JSON.stringify({native:evidence,noJsRecords:ids.size,ranges},null,2));
 console.log('PASS native target-size/spacing, visible keyboard focus/exit, no-JS skip and 23-record pagination at 1280/640/320px');
}finally{await c.close();await b.close();}
