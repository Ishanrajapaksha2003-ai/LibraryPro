const { chromium } = require('playwright');
const base='http://127.0.0.1:8099/index.php?route=';
(async()=>{const b=await chromium.launch();
const ctx=await b.newContext({viewport:{width:1280,height:900}});const p=await ctx.newPage();
await p.goto(base+'auth/login');await p.fill('input[name=email]','admin@library.lk');await p.fill('input[name=password]','Admin@123');await Promise.all([p.waitForNavigation(),p.click('button[type=submit]')]);
for(const r of ['dashboard/index','books/index','desk/index','loans/overdue']){
  await p.goto(base+r);
  const bad=[];let first=null;
  for(let i=0;i<60;i++){await p.keyboard.press('Tab');
    const info=await p.evaluate(()=>{const e=document.activeElement;if(!e||e===document.body)return null;const cs=getComputedStyle(e);const r=e.getBoundingClientRect();
      const vis=(cs.outlineStyle!=='none'&&parseFloat(cs.outlineWidth)>0)||cs.boxShadow!=='none';
      return {t:e.tagName+'.'+e.className+' '+(e.textContent||e.name||'').trim().slice(0,20),vis,w:r.width,h:r.height,off:r.bottom<0||r.top>innerHeight+2000}});
    if(!info)continue; if(!first)first=info.t; if(!info.vis)bad.push('NOFOCUS '+info.t);}
  console.log(r,'first tab stop:',first,bad.length?bad.slice(0,5):'all focusable show ring');
}
// skip link works
await p.goto(base+'dashboard/index',{waitUntil:'domcontentloaded'});await p.waitForTimeout(1500);await p.keyboard.press('Tab');await p.keyboard.press('Enter');await p.waitForTimeout(300);
console.log('skip link moves focus to:',await p.evaluate(()=>document.activeElement.id||document.activeElement.tagName));
// mobile menu + target sizes
const m=await b.newContext({viewport:{width:375,height:800},hasTouch:true,isMobile:true});const q=await m.newPage();
await q.goto(base+'auth/login');await q.fill('input[name=email]','admin@library.lk');await q.fill('input[name=password]','Admin@123');await Promise.all([q.waitForNavigation(),q.click('button[type=submit]')]);
for(const r of ['dashboard/index','books/index','loans/overdue']){await q.goto(base+r,{waitUntil:'domcontentloaded'});await q.waitForTimeout(800);
 const small=await q.evaluate(()=>[...document.querySelectorAll('a,button,input:not([type=hidden]),select')].filter(e=>{const r=e.getBoundingClientRect();const cs=getComputedStyle(e);return r.width>0&&cs.visibility!=='hidden'&&(r.height<40||r.width<40)&&!e.closest('.sr-only')&&e.className.indexOf('skip')<0}).map(e=>e.tagName+'.'+e.className+' "'+(e.textContent||e.name||'').trim().slice(0,18)+'" '+Math.round(e.getBoundingClientRect().width)+'x'+Math.round(e.getBoundingClientRect().height)).slice(0,8));
 console.log('mobile',r,'small targets:',small.length?small:'none')}
const mb=await q.evaluate(()=>{const b=document.querySelector('.menu-btn');return b?[b.getAttribute('aria-expanded'),b.getAttribute('aria-controls'),b.getAttribute('aria-label')]:null});console.log('menu btn aria',mb);
await b.close()})();
