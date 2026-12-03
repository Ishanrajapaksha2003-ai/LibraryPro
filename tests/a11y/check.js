const { chromium } = require('playwright');
const base='http://127.0.0.1:8099/index.php?route=';
const pages=['dashboard/index','books/index','books/detail&id=1','books/create','members/index','members/create','desk/index','loans/index','loans/issueForm','loans/overdue','payments/index','reservations/index','categories/index','reports/index','analytics/index','audit/index','profile/index','profile/security','notifications/index','api/docs','books/import'];
const fn = () => {
  const out=[];
  const lum=c=>{const a=c.map(v=>{v/=255;return v<=.03928?v/12.92:Math.pow((v+.055)/1.055,2.4)});return .2126*a[0]+.7152*a[1]+.0722*a[2]};
  const parse=s=>{const m=s.match(/rgba?\(([^)]+)\)/);if(!m)return null;const p=m[1].split(/[ ,\/]+/).filter(Boolean).map(Number);return {c:p.slice(0,3),a:p.length>3?p[3]:1}};
  const bgOf=el=>{let layers=[];for(let e=el;e;e=e.parentElement){const b=parse(getComputedStyle(e).backgroundColor);if(b&&b.a>0){layers.push(b);if(b.a>=1)break}}
    let base=[255,255,255];for(let i=layers.length-1;i>=0;i--){const l=layers[i];base=base.map((v,k)=>l.c[k]*l.a+v*(1-l.a))}return base};
  const ratio=(a,b)=>{const x=lum(a),y=lum(b);return (Math.max(x,y)+.05)/(Math.min(x,y)+.05)};
  // contrast
  const seen=new Set();
  document.querySelectorAll('body *').forEach(el=>{
    if(!el.childNodes.length)return;
    const txt=[...el.childNodes].filter(n=>n.nodeType===3&&n.textContent.trim()).map(n=>n.textContent.trim()).join(' ');
    if(!txt)return; const cs=getComputedStyle(el); const r=el.getBoundingClientRect();
    if(cs.visibility==='hidden'||cs.display==='none'||r.width===0||r.height===0)return;
    if(el.closest('svg,.sr-only,[hidden]'))return;
    const fg=parse(cs.color); if(!fg)return; const bg=bgOf(el);
    const fgc=fg.c.map((v,k)=>v*fg.a+bg[k]*(1-fg.a));
    const rt=ratio(fgc,bg); const size=parseFloat(cs.fontSize); const bold=parseInt(cs.fontWeight)>=700;
    const need=(size>=24||(size>=18.66&&bold))?3:4.5;
    if(rt<need){const key=el.tagName+el.className+txt.slice(0,20);if(!seen.has(key)){seen.add(key);out.push(`CONTRAST ${rt.toFixed(2)}<${need} <${el.tagName.toLowerCase()} class="${el.className}"> "${txt.slice(0,30)}"`)}}
  });
  // labels
  document.querySelectorAll('input:not([type=hidden]):not([type=submit]),select,textarea').forEach(i=>{
    const has=i.getAttribute('aria-label')||i.getAttribute('aria-labelledby')||(i.id&&document.querySelector(`label[for="${i.id}"]`))||i.closest('label');
    if(!has)out.push(`NOLABEL <${i.tagName.toLowerCase()} name="${i.name}">`)});
  document.querySelectorAll('button,a').forEach(b=>{
    const n=(b.textContent||'').trim()||b.getAttribute('aria-label')||b.getAttribute('title');
    if(!n&&!b.querySelector('img[alt]'))out.push(`NONAME <${b.tagName.toLowerCase()} class="${b.className}" href="${b.getAttribute('href')}">`)});
  document.querySelectorAll('img:not([alt])').forEach(i=>out.push('IMG no alt '+i.src));
  const h1=document.querySelectorAll('h1').length; if(h1!==1)out.push('H1 count '+h1);
  let prev=0;document.querySelectorAll('h1,h2,h3,h4').forEach(h=>{const l=+h.tagName[1];if(prev&&l>prev+1)out.push(`HEADING skip h${prev}->h${l} "${h.textContent.trim().slice(0,25)}"`);prev=l});
  if(!document.documentElement.lang)out.push('NO html lang');
  if(!document.querySelector('main'))out.push('NO main');
  const ids={};document.querySelectorAll('[id]').forEach(e=>{ids[e.id]=(ids[e.id]||0)+1});Object.entries(ids).forEach(([k,v])=>{if(v>1)out.push('DUP id '+k)});
  document.querySelectorAll('table').forEach(t=>{if(!t.querySelector('th'))out.push('TABLE no th');t.querySelectorAll('th').forEach(h=>{if(!h.textContent.trim()&&!h.getAttribute('aria-label'))out.push('EMPTY th')})});
  return out;
};
(async()=>{const b=await chromium.launch();
for(const theme of ['light','dark']){
 const ctx=await b.newContext({viewport:{width:1280,height:900},colorScheme:theme});const p=await ctx.newPage();
 await p.goto(base+'auth/login');
 const lo=await p.evaluate(fn);console.log(`[${theme}] login`,lo.length?lo:'ok');
 await p.fill('input[name=email]','admin@library.lk');await p.fill('input[name=password]','Admin@123');await Promise.all([p.waitForNavigation(),p.click('button[type=submit]')]);
 for(const r of pages){await p.goto(base+r);await p.waitForTimeout(250);const o=await p.evaluate(fn);console.log(`[${theme}] ${r}`,o.length?o:'ok')}
 await ctx.close();}
await b.close()})();
