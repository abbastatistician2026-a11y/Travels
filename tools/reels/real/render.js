// AD_DIR=<work> node render.js travel|pilot preview | full <part> <parts>
const {chromium}=require('playwright'),fs=require('fs'),path=require('path'),[n,mode='preview',part=0,parts=1]=process.argv.slice(2),W=process.env.AD_DIR,tl=JSON.parse(fs.readFileSync(`${W}/${n}_timeline.json`));
const uri=(f,t)=>`data:image/${t};base64,`+fs.readFileSync(f).toString('base64'),med={};for(const g of tl.scenes.flatMap(s=>s.img.split(',')))med[g]??=[uri(`${W}/img/${g}_x.jpg`,'jpeg'),uri(`${W}/img/${g}_d.png`,'png')];
(async()=>{const b=await chromium.launch({args:['--use-gl=angle','--use-angle=swiftshader','--enable-unsafe-swiftshader']}),p=await(await b.newContext({viewport:{width:1080,height:1920}})).newPage();p.on('pageerror',e=>console.log('ERR',e.message));
await p.goto('file://'+path.resolve(__dirname,'ad.html'));await p.evaluate(([n,t,m])=>init(n,t,m),[n,tl,med]);await p.evaluate(()=>document.fonts.ready);
const shot=async(t,f,q)=>{await p.evaluate(async t=>{render(t);await Promise.all([...document.images].map(i=>i.decode().catch(()=>0)))},t);await p.screenshot({path:f,type:'jpeg',quality:q})};
if(mode=='preview'){const d=`${W}/prev_${n}`;fs.rmSync(d,{recursive:true,force:true});fs.mkdirSync(d);let i=0;for(const s of tl.scenes)for(const k of s.app?[.1,.35,.9]:s.img.includes(',')?[.3,.8]:[.7])await shot(s.start+(s.end-s.start)*k,`${d}/${String(i++).padStart(2,'0')}.jpg`,80)}
else{const d=`${W}/frames_${n}`;fs.mkdirSync(d,{recursive:true});const N=Math.round(tl.total*30);for(let i=Math.floor(N*part/parts);i<Math.floor(N*(+part+1)/parts);i++)await shot(i/30,`${d}/${String(i).padStart(5,'0')}.jpg`,96)}
console.log(n,mode,part,'ok');await b.close()})();
