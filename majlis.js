(()=>{'use strict';
const q=s=>document.querySelector(s),all=s=>[...document.querySelectorAll(s)];
// العدّ التنازلي: الوقت المتبقي من الخادم، فلا تؤثر ساعة الهاتف.
all('.ctd').forEach(c=>{const end=performance.now()+c.dataset.left*1000,b=c.querySelectorAll('b');const f=()=>{const s=Math.max(0,Math.ceil((end-performance.now())/1000));[Math.floor(s/86400),Math.floor(s/3600)%24,Math.floor(s/60)%60].forEach((v,i)=>{const t=String(v).padStart(2,'0');if(b[i].textContent!=t)b[i].textContent=t});if(!s){clearInterval(iv);if(q('.mh'))setTimeout(()=>location.reload(),2500)}};const iv=setInterval(f,1000);f();document.addEventListener('visibilitychange',f)});
const h=q('.mh');if(!h)return;
let tm;const say=m=>{const t=q('.toast');t.textContent=m;t.hidden=false;clearTimeout(tm);tm=setTimeout(()=>t.hidden=true,3500)};
const url=u=>new URL(MK.api+u),hd=MK.nonce?{'X-WP-Nonce':MK.nonce}:{};
const post=(u,d)=>fetch(url(u),{method:'POST',headers:Object.assign({'Content-Type':'application/json'},hd),body:JSON.stringify(Object.assign({key:MK.key},d))}).then(r=>r.json().then(b=>{if(!r.ok)throw new Error(b.message||'');return b}));
const bad=e=>say(e.message||'تعذّر الإرسال. حاول مرة أخرى بعد قليل.');
all('.vt').forEach((b,i)=>b.onclick=()=>post('vote',{o:i}).then(d=>{const t=d.votes.reduce((x,y)=>x+y,0)||1;all('.vt').forEach((x,k)=>{x.setAttribute('aria-pressed',k==i);const p=Math.round(d.votes[k]/t*100);x.querySelector('i').style.width=p+'%';x.querySelector('em').textContent=p+'%'});say('شكراً، وصل رأيك.')}).catch(bad));
const fm=q('.qq form');fm.onsubmit=e=>{e.preventDefault();const v=fm.ask.value.trim();if(v.length<5){say('اكتب سؤالك أولاً.');return}post('ask',{q:v,site:fm.site.value}).then(()=>{fm.reset();say('وصل سؤالك للدكتور. شكراً لك.')}).catch(bad)};
const rm=q('.rem');if(rm&&/iPad|iPhone|iPod|Macintosh/.test(navigator.userAgent)){rm.href=rm.dataset.ics;rm.removeAttribute('target')}
all('[data-tab]').forEach(b=>b.onclick=()=>{all('[data-tab]').forEach(x=>x.setAttribute('aria-pressed',x==b));all('[data-pane]').forEach(p=>p.hidden=p.dataset.pane!=b.dataset.tab)});
const v=q('[data-yt]');if(v)v.onclick=e=>{e.preventDefault();const f=document.createElement('iframe');f.src='https://www.youtube-nocookie.com/embed/'+v.dataset.yt+'?autoplay=1&rel=0';f.allow='autoplay; encrypted-media; picture-in-picture; fullscreen';f.allowFullscreen=true;f.title=v.getAttribute('aria-label');f.className='vid';f.referrerPolicy='strict-origin-when-cross-origin';v.replaceWith(f)};
const s=q('.shr');if(s)s.onclick=()=>{const u=s.dataset.u;if(navigator.share)navigator.share({title:s.dataset.t,url:u}).catch(()=>{});else (navigator.clipboard?navigator.clipboard.writeText(u):Promise.reject()).then(()=>say('نُسخ رابط اللقاء.')).catch(()=>prompt('انسخ الرابط:',u))};
// كل دقيقة: هل بدأ البث أو انتهى؟ وما السؤال الذي يُجاب عنه الآن؟
setInterval(()=>{if(document.hidden)return;fetch(url('live'),{headers:hd}).then(r=>r.json()).then(d=>{if((d.phase!=h.dataset.phase||d.at!=h.dataset.at)&&!fm.ask.value&&!q('iframe.vid')){location.reload();return}const o=q('.aud');if(o&&d.phase=='live'){o.hidden=!d.q.length;o.querySelector('ol').replaceChildren(...d.q.map(t=>{const l=document.createElement('li');l.textContent=t;return l}))}}).catch(()=>{})},60000);
})();
