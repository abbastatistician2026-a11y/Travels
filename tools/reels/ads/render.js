// node render.js travel|pilot preview | full <part> <parts>   (timeline + frames in $AD_DIR)
const {chromium}=require('playwright'),fs=require('fs'),path=require('path');
const [n,mode='preview',part=0,parts=1]=process.argv.slice(2),W=process.env.AD_DIR,tl=JSON.parse(fs.readFileSync(`${W}/${n}_timeline.json`));
(async()=>{const b=await chromium.launch(),p=await(await b.newContext({viewport:{width:1080,height:1920}})).newPage(),errs=[];p.on('pageerror',e=>errs.push(e.message));p.on('console',m=>m.type()=='error'&&errs.push(m.text()));
 await p.goto('file://'+path.resolve(__dirname,'ad.html'));await p.evaluate(([n,t])=>{init(n,t);render(3)},[n,tl]);await p.evaluate(()=>document.fonts.load('800 40px Baloo','அa').then(()=>document.fonts.ready));
 if(mode=='preview'){const d=`${W}/prev_${n}`;fs.mkdirSync(d,{recursive:true});let i=0;for(const s of tl.scenes){for(const k of[.45,.93]){await p.evaluate(t=>render(t),s.start+(s.end-s.start)*k);await p.waitForTimeout(40);await p.screenshot({path:`${d}/${String(i++).padStart(2,'0')}.jpg`,type:'jpeg',quality:75})}}}
 else{const d=`${W}/frames_${n}`;fs.mkdirSync(d,{recursive:true});const N=Math.round(tl.total*30),a=Math.floor(N*part/parts),z=Math.floor(N*(+part+1)/parts);for(let i=a;i<z;i++){await p.evaluate(async t=>{render(t);await Promise.all([...document.querySelectorAll('image')].map(e=>e.decode?.().catch(()=>0)))},i/30);await p.screenshot({path:`${d}/${String(i).padStart(5,'0')}.jpg`,type:'jpeg',quality:96})}}
 console.log(n,mode,part,'errors',JSON.stringify([...new Set(errs)]));await b.close()})();
