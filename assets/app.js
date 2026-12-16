(()=>{'use strict';

const q=s=>document.querySelector(s),all=s=>[...document.querySelectorAll(s)];
all('[data-p]').forEach(b=>b.onclick=()=>{const o=b.getAttribute('aria-expanded')=='true';all('[data-p]').forEach(x=>{x.setAttribute('aria-expanded','false');q('#p-'+x.dataset.p).hidden=true});if(!o){b.setAttribute('aria-expanded','true');q('#p-'+b.dataset.p).hidden=false}});
all('.tabs button').forEach(b=>b.onclick=()=>{all('.tabs button').forEach(x=>x.setAttribute('aria-pressed',x==b));const t=b.textContent;let n=0;all('.posts li').forEach(l=>{l.hidden=n>=6||(t!='الكل'&&!l.dataset.c.split('|').includes(t));if(!l.hidden)n++})});
const ds=all('.dock a');addEventListener('scroll',()=>{let c=ds[0];ds.forEach(a=>{if(q(a.hash).getBoundingClientRect().top<120)c=a});if(innerHeight+scrollY>=document.documentElement.scrollHeight-4)c=ds[3];ds.forEach(x=>x.classList.toggle('on',x==c))},{passive:true});
q('.no').onclick=()=>q('#inst').hidden=true;
const SND=['intro','tap','open','page'];let ac,buf={},on=true,intro,played=false;try{on=localStorage.getItem('mk-snd')!='0'}catch(e){}
const sb=q('#snd');const pb=()=>sb.setAttribute('aria-pressed',on);pb();
try{ac=new (window.AudioContext||window.webkitAudioContext)()}catch(e){}
const ready=ac?Promise.all(SND.map(k=>fetch(MK.assets+'snd/'+k+'.mp3').then(x=>x.arrayBuffer()).then(x=>new Promise(r=>ac.decodeAudioData(x,b=>{buf[k]=b;r()},r))).catch(()=>{}))):Promise.resolve();
const play=k=>{if(!on||!ac||!buf[k])return;const g=ac.createGain(),n=ac.createBufferSource();n.buffer=buf[k];n.connect(g);g.connect(ac.destination);n.start();return{n,g}};
const quiet=()=>{if(intro){intro.g.gain.setTargetAtTime(0,ac.currentTime,.08);intro=null}};
const chime=()=>{if(played)return;played=true;ready.then(()=>{quiet();intro=play('intro')})};
const sp=q('#splash');let st;if(ac)ac.onstatechange=()=>{if(ac.state=='running'&&!sp.classList.contains('off'))chime()};
const open_=()=>{played=false;sp.classList.remove('off','wait');const i=sp.querySelector('i');i.replaceWith(i.cloneNode());clearTimeout(st);if(ac&&ac.state=='running')chime();st=setTimeout(()=>{if(on&&ac&&ac.state!='running')sp.classList.add('wait');else sp.classList.add('off')},2900)};
sp.onclick=()=>{const w=sp.classList.contains('wait')||!played;if(on&&ac)ac.resume().then(()=>{if(w)chime()});clearTimeout(st);sp.classList.add('off')};
let seen=false;try{seen=sessionStorage.getItem('mk-in')=='1';sessionStorage.setItem('mk-in','1')}catch(e){}if(seen){played=true;sp.classList.add('off')}else open_();
sb.onclick=()=>{on=!on;pb();if(!on)quiet();else if(ac)ac.resume().then(()=>play('tap'));try{localStorage.setItem('mk-snd',on?'1':'0')}catch(e){}};
document.addEventListener('click',e=>{const t=e.target.closest('a,button');if(!t||t==sb||sp.contains(t))return;const k=t.dataset.p?'open':t.closest('.ctl')?'page':'tap';if(ac)ac.resume().then(()=>play(k));if(on&&navigator.vibrate)navigator.vibrate(8)});const tr=q('.track'),sg=all('.seg button'),ct=q('.ctl');let cur=0,tmr,stop=matchMedia('(prefers-reduced-motion:reduce)').matches;
const arm=()=>{clearTimeout(tmr);if(!stop)tmr=setTimeout(()=>go((cur+1)%3),6000)};
const paint=()=>{sg.forEach((b,i)=>{b.className=i<cur?'done':i==cur?'on':'';b.setAttribute('aria-current',i==cur)});ct.classList.toggle('stop',stop)};
const go=i=>{tr.scrollTo({left:-i*tr.clientWidth,behavior:stop?'auto':'smooth'})};
let se;tr.addEventListener('scroll',()=>{clearTimeout(se);se=setTimeout(()=>{const i=Math.round(Math.abs(tr.scrollLeft)/tr.clientWidth);if(i!=cur){cur=i;paint()}arm()},120)},{passive:true});
sg.forEach((b,i)=>b.onclick=()=>go(i));q('.prev').onclick=()=>go((cur+2)%3);q('.next').onclick=()=>go((cur+1)%3);
q('.pp').onclick=e=>{stop=!stop;e.currentTarget.setAttribute('aria-label',stop?'تشغيل الحركة':'إيقاف الحركة');e.currentTarget.querySelector('path').setAttribute('d',stop?'M8 5l11 7-11 7z':'M8 5v14M16 5v14');paint();arm()};paint();arm();const post=(u,d)=>fetch(MK.api+u,{method:'POST',headers:Object.assign({'Content-Type':'application/json'},MK.nonce?{'X-WP-Nonce':MK.nonce}:{}),body:JSON.stringify(Object.assign({key:MK.key},d))}).then(r=>r.json().then(b=>{if(!r.ok)throw new Error(b.message||'');return b}));
const shut=m=>say(m||'تعذّر الإرسال. حاول مرة أخرى بعد قليل.');
all('.vt').forEach((b,i)=>b.onclick=()=>post('vote',{o:i}).then(d=>{const t=d.votes.reduce((x,y)=>x+y,0)||1;all('.vt').forEach((x,k)=>{x.setAttribute('aria-pressed',k==i);const p=Math.round(d.votes[k]/t*100);x.querySelector('i').style.width=p+'%';x.querySelector('em').textContent=p+'%'});say('شكراً، وصل رأيك.')}).catch(e=>shut(e.message)));
q('.qq form').onsubmit=e=>{e.preventDefault();const f=e.target,v=f.ask.value.trim();if(v.length<5){say('اكتب سؤالك أولاً.');return}post('ask',{q:v,site:f.site.value}).then(()=>{f.reset();say('وصل سؤالك للدكتور. شكراً لك.')}).catch(x=>shut(x.message))};
let tm;const say=m=>{const t=q('.toast');t.textContent=m;t.hidden=false;clearTimeout(tm);tm=setTimeout(()=>t.hidden=true,3500)};let ip;const standalone=matchMedia('(display-mode:standalone)').matches||navigator.standalone;if(standalone)q('#inst').hidden=true;
addEventListener('beforeinstallprompt',e=>{e.preventDefault();ip=e});
q('.go').onclick=()=>{if(ip){ip.prompt();ip=null}else if(MK.preview)say('هذه مسودة. يعمل التثبيت بعد اعتماد الواجهة.');else if(/iPad|iPhone|iPod/.test(navigator.userAgent))say('من زر المشاركة اختر «إضافة إلى الشاشة الرئيسية».');else say('من قائمة المتصفح اختر «تثبيت التطبيق» أو «إضافة إلى الشاشة الرئيسية».')};
if(!MK.preview&&'serviceWorker' in navigator)navigator.serviceWorker.register(MK.sw).catch(()=>{});
all('[data-soon]').forEach(b=>b.onclick=()=>say('رابط '+b.dataset.soon+' يُضاف عند استلامه.'));

})();
