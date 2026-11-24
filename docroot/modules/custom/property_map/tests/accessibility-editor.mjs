// Synthetic local editor only. Never run on an IDE/customer site.
import assert from 'node:assert/strict';
const {chromium}=await import(process.env.PLAYWRIGHT_MODULE||'playwright');
const [base]=process.argv.slice(2);const b=await chromium.launch({executablePath:process.env.BROWSER_PATH||'/opt/google/chrome/chrome',headless:true,args:['--no-sandbox']});const p=await b.newPage();
try{
 await p.goto(base+'/user/login');await p.locator('#edit-name').fill('admin');await p.locator('#edit-pass').fill('isolated-test-only');await Promise.all([p.waitForURL(u=>!u.pathname.endsWith('/login')),p.getByRole('button',{name:'Log in',exact:true}).click()]);
 await p.goto(base+'/admin/structure/block/manage/synthetic_editor');
 const title=p.getByLabel('Map accessible title',{exact:true});assert.equal(await title.count(),1);await title.fill('Synthetic "map" & route');
 await p.getByRole('button',{name:'Save block',exact:true}).click();await p.waitForURL(u=>!u.pathname.includes('/manage/'));
 await p.goto(base+'/admin/structure/block/manage/synthetic_editor');assert.equal(await title.inputValue(),'Synthetic "map" & route');
 const address=p.locator('input[name="settings[data][locations][0][address]"]'),value=await address.inputValue();await address.fill('');
 await p.getByRole('button',{name:'Save block',exact:true}).click();
 assert.equal(await address.getAttribute('aria-invalid'),'true','exact invalid input is exposed');
 const described=await address.evaluate(e=>(e.getAttribute('aria-describedby')||'').split(/\s+/).map(id=>document.getElementById(id)?.textContent||'').join(' '));assert.match(described,/Enter a location address/,'input is directly described by its error without requiring Inline Form Errors');
 assert.match(await p.locator('body').innerText(),/Enter a location address/);
 await p.getByRole('button',{name:'Save block',exact:true}).click();
 assert.equal(await address.getAttribute('aria-invalid'),'true','repeated invalid save remains correctly associated');
 assert.match(await address.evaluate(e=>(e.getAttribute('aria-describedby')||'').split(/\s+/).map(id=>document.getElementById(id)?.textContent||'').join(' ')),/Enter a location address/);
 await address.fill(value);await p.getByRole('button',{name:'Save block',exact:true}).click();await p.waitForURL(u=>!u.pathname.includes('/manage/'));
 console.log('PASS optional accessible title persistence, conditional instructions and exact input/error-description association');
}finally{await b.close();}
