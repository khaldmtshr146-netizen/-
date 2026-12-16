(()=>{'use strict';
const q=s=>document.querySelector(s),b=q('.lsn'),ac=q('.ac'),S=window.speechSynthesis;if(!b||!ac||!S||!window.SpeechSynthesisUtterance)return;
// المقاطع: كل فقرة تُقسم إلى جمل قصيرة، لأن بعض الهواتف تتوقف في النصوص الطويلة.
const own=[...ac.querySelectorAll('p,h1,h2,h3,h4,h5,h6,li,blockquote,td')].filter(e=>!e.querySelector('p,h1,h2,h3,h4,h5,h6,li,blockquote,td')&&/[ء-ي]{2}/.test(e.textContent));
const L=[],cut=(e,t)=>{t=t.replace(/https?:\/\/\S+/g,' ').replace(/\s+/g,' ').trim();(t.match(/[^.!؟?؛:]+[.!؟?؛:]*/g)||[]).forEach(s=>{s=s.trim();while(s.length>170){let i=s.lastIndexOf('،',170);if(i<50)i=s.lastIndexOf(' ',170);if(i<50)i=170;L.push([e,s.slice(0,i+1)]);s=s.slice(i+1).trim()}if(/[\p{L}\p{N}]/u.test(s))L.push([e,s])})};
cut(null,q('.ar h1').textContent);own.length?own.forEach(e=>cut(e,e.textContent)):cut(null,ac.textContent);
if(L.reduce((n,x)=>n+x[1].length,0)<260)return;b.hidden=false;
let tm;const say=m=>{const t=q('.toast');t.textContent=m;t.hidden=false;clearTimeout(tm);tm=setTimeout(()=>t.hidden=true,6000)};
const none=()=>{stop();say('لا يوجد صوت عربي في هذا الجهاز. أضفه من إعدادات الهاتف: تحويل النص إلى كلام.')};
const R=[1,1.2,.85],N=['السرعة عادية','أسرع','أبطأ'];let i=0,k=0,run=false,ri=0,wd,cur;try{ri=+localStorage.getItem('mk-rate')||0}catch(e){}if(!R[ri])ri=0;
const I={p:'M8 5l11 7-11 7z',w:'M8 5v14M16 5v14'},bar=document.createElement('div');bar.className='lbar';bar.hidden=true;bar.setAttribute('role','group');bar.setAttribute('aria-label','الاستماع للمقال');
bar.innerHTML='<button type="button" class="lp"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path/></svg></button><div><b></b><i><u></u></i></div><button type="button" class="lr"></button><button type="button" class="lx" aria-label="إنهاء الاستماع"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M5 5l14 14M19 5L5 19"/></svg></button>';
document.body.append(bar);const $=s=>bar.querySelector(s);
const draw=()=>{$('.lp').setAttribute('aria-label',run?'إيقاف مؤقت':'متابعة');$('path').setAttribute('d',run?I.w:I.p);$('b').textContent=run?'يُقرأ المقال الآن':'القراءة متوقفة';$('u').style.width=Math.round(i/L.length*100)+'%';$('.lr').textContent=N[ri]};
const mark=e=>{if(e==cur)return;if(cur)cur.classList.remove('rdn');const was=cur;cur=e;if(!e)return;e.classList.add('rdn');const r=(was||e).getBoundingClientRect();if(r.bottom>-200&&r.top<innerHeight+200)e.scrollIntoView({block:'center',behavior:matchMedia('(prefers-reduced-motion:reduce)').matches?'auto':'smooth'})};
const voice=()=>{const a=S.getVoices().filter(v=>/^ar/i.test(v.lang));return a.find(v=>/natural|enhanced|premium|google/i.test(v.name))||a.find(v=>v.localService)||a[0]};
const next=()=>{const t=++k;clearTimeout(wd);if(i>=L.length){stop();say('انتهت قراءة المقال.');return}
const u=new SpeechSynthesisUtterance(L[i][1]),v=voice();if(!v&&S.getVoices().length){none();return}
if(v)u.voice=v;u.lang=v?v.lang.replace('_','-'):'ar-SA';u.rate=R[ri];u.onstart=()=>clearTimeout(wd);u.onend=()=>{if(t==k&&run){i++;draw();next()}};u.onerror=e=>{if(t!=k||/interrupted|canceled/.test(e.error))return;e.error=='not-allowed'?halt():none()};
wd=setTimeout(()=>{if(t==k&&!S.speaking)none()},6000);mark(L[i][0]);S.speak(u)};
const halt=()=>{run=false;k++;clearTimeout(wd);S.cancel();draw()},go=()=>{S.cancel();run=true;bar.hidden=false;document.body.classList.add('lon');draw();next()};
const stop=()=>{halt();i=0;mark(null);bar.hidden=true;document.body.classList.remove('lon')};
b.onclick=()=>run?halt():go();$('.lp').onclick=()=>run?halt():go();$('.lx').onclick=()=>{stop();b.focus({preventScroll:true})};
$('.lr').onclick=()=>{ri=(ri+1)%R.length;try{localStorage.setItem('mk-rate',ri)}catch(e){}if(run)go();else draw()};
S.getVoices();addEventListener('pagehide',()=>S.cancel());
})();
