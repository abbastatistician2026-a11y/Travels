// Drawing kit: every function returns an SVG string for the current frame.
const N='#0A1128',N2='#14213D',G='#FFC93C',G2='#D4A23A',CR='#FBF8F1',GR='#18B05A',RD='#F0453A',SK='#C98A5B',TL='#12B5A6';
const cl=(x,a=0,b=1)=>Math.max(a,Math.min(b,x)),lerp=(a,b,k)=>a+(b-a)*k;
const eo=x=>1-Math.pow(1-cl(x),3),eio=x=>{x=cl(x);return x<.5?4*x*x*x:1-Math.pow(-2*x+2,3)/2};
const pop=(t,at=0,d=.55)=>{const x=(t-at)/d;if(x<=0)return 0;if(x>=1)return 1;return 1+Math.pow(2,-9*x)*Math.sin((x*9-.75)*2.094)};
const sin=Math.sin,PI=Math.PI,rnd=i=>{const v=Math.sin(i*127.1+11.7)*43758.5453;return v-Math.floor(v)};
const g=(x,y,s,r,...c)=>`<g transform="translate(${x.toFixed(2)} ${y.toFixed(2)}) rotate(${(r||0).toFixed(2)}) scale(${Math.max(s,.0001).toFixed(4)})">${c.join('')}</g>`;
const op=(o,...c)=>o<=0?'':`<g opacity="${cl(o).toFixed(3)}">${c.join('')}</g>`;
const R=(x,y,w,h,r,f,x2='')=>`<rect x="${x}" y="${y}" width="${Math.max(w,0)}" height="${Math.max(h,0)}" rx="${r}" fill="${f}" ${x2}/>`;
const C=(x,y,r,f,x2='')=>`<circle cx="${x}" cy="${y}" r="${Math.max(r,0)}" fill="${f}" ${x2}/>`;
const EL=(x,y,a,b,f,x2='')=>`<ellipse cx="${x}" cy="${y}" rx="${Math.max(a,0)}" ry="${Math.max(b,0)}" fill="${f}" ${x2}/>`;
const P=(d,f,x2='')=>`<path d="${d}" fill="${f}" ${x2}/>`;
const L=(d,c,w,x2='')=>`<path d="${d}" fill="none" stroke="${c}" stroke-width="${w}" stroke-linecap="round" stroke-linejoin="round" ${x2}/>`;
const O=(w=7)=>`stroke="${N}" stroke-width="${w}" stroke-linejoin="round" stroke-linecap="round"`;
const MC=document.createElement('canvas').getContext('2d');
const T=(x,y,s,z,f='#fff',o={})=>{if(o.mw){MC.font=`800 100px Baloo,'Noto Color Emoji'`;const w=MC.measureText(s).width*z/100;if(w>o.mw)z*=o.mw/w}return `<text x="${x}" y="${y}" font-size="${z}" fill="${f}" text-anchor="${o.a||'middle'}" ${o.k?`stroke="${o.k}" stroke-width="${o.w||z*.2}" stroke-linejoin="round" paint-order="stroke"`:''} ${o.x||''}>${s}</text>`};
const IM=(h,x,y,w,ht,e='')=>`<image href="${h}" x="${x}" y="${y}" width="${w}" height="${ht}" ${e}/>`;
const title=(t,y,a,b,z=112,at=.05)=>g(540,y,pop(t,at),-2,T(0,0,a,z,'#fff',{k:N,mw:960}))+(b?g(540,y+z*1.12,pop(t,at+.16),-2,T(0,0,b,z,G,{k:N,mw:960})):'');
const grad=(id,a,b)=>`<linearGradient id="${id}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="${a}"/><stop offset="1" stop-color="${b}"/></linearGradient>`;
const sky=(a,b)=>`<defs>${grad('sk',a,b)}</defs>`+R(-60,-60,1200,2040,0,'url(#sk)');
const rays=(t,a,b,cy=820)=>{let s=R(-60,-60,1200,2040,0,a),d='';for(let i=0;i<14;i++){const q=i*PI/7+t*.22;d+=`M540 ${cy}L${540+1800*Math.cos(q)} ${cy+1800*sin(q)}L${540+1800*Math.cos(q+.224)} ${cy+1800*sin(q+.224)}Z`}return s+P(d,b)};
const dots=(t,c)=>{let s='';for(let i=0;i<9;i++)for(let j=0;j<15;j++)s+=C(i*140+(j%2)*70-20,j*140+(t*30)%140*1-60,11+3*sin(t*2+i+j),c);return s};
const cloud=(x,y,s)=>g(x,y,s,0,P('M-110 30a45 45 0 0 1 20-86a70 70 0 0 1 128-16a52 52 0 0 1 66 102z','#fff','opacity=".95"'));
const palm=(x,y,s,t,k=0)=>{const w=sin(t*1.6+k)*4;let f='';for(const a of[-165,-135,-95,-50,-15,12])f+=g(22,-330,1,a+w,P('M0 0Q90-46 190 16Q90-4 0 14Z','#1F9D4D',O(5)));return g(x,y,s,0,P('M-18 0Q-6-180 12-335L34-332Q26-170 26 0Z','#9A6534',O(5)),f,C(10,-318,17,'#7A4A21',O(4)),C(40,-312,17,'#7A4A21',O(4)))};
const gopuram=(x,y,s)=>{let r='';const c=['#F58A5B','#F9C74F','#4CC9B0','#F2789F','#6FA8FF'];for(let i=0;i<5;i++){const w=250-i*38,yy=-i*62-62;r+=P(`M${-w/2} ${yy+62}L${-w/2+14} ${yy}H${w/2-14}L${w/2} ${yy+62}Z`,c[i],O(5));for(let j=-2+(i>2);j<=2-(i>2);j++)r+=R(j*36*(1-i*.08)-8,yy+18,16,30,8,'#fff9')}r+=P('M-52-310Q0-385 52-310Z',G,O(5))+C(0,-356,9,G,O(4));return g(x,y,s,0,r,P('M-32 0V-44Q0-78 32-44V0Z',N2))};
const house=(x,y,s,c='#FFB199')=>g(x,y,s,0,R(-150,-190,300,190,6,c,O()),P('M-180-185L0-310L180-185Z','#D6503F',O()),R(-38,-120,76,120,6,'#8B5A2B',O(6)),C(22,-58,6,G),R(-122,-140,62,58,6,'#BFE9FF',O(6)),R(62,-140,62,58,6,'#BFE9FF',O(6)),L('M-30 6Q0-12 30 6','#fff',5));
const road=(y,t,v=900)=>{let s=R(-60,y,1200,260,0,'#3B4256')+R(-60,y,1200,12,0,'#fff8');for(let i=-1;i<8;i++)s+=R(i*190-((t*v)%190),y+118,110,16,8,G);return s};
const ground=(y,c='#5CC46B')=>R(-60,y,1200,1000,0,c);
// people. o: skin, shirt, hair(short|curly|cap|bun|old), m mouth 0..1, mood, look, beard, mous, phone, armUp
const head=(o,t)=>{const m=o.m||0,sk=o.skin||SK,bl=((t+(o.k||0))%3.1)<.12?.08:1,wd=o.wide?1.3:1,lx=(o.look||0)*9,h=o.hc||'#1B1420';
 let s=C(-96,6,20,sk,O())+C(96,6,20,sk,O())+EL(0,0,94,108,sk,O());
 if(o.beard)s+=P('M-93 8Q-86 104 0 110Q86 104 93 8Q74 52 44 46Q0 34-44 46Q-74 52-93 8Z',h);
 if(o.hair=='cap')s+=g(0,-34,1,0,P('M-100-30Q-96-122 0-126Q96-122 100-30Z','#fff',O())+P('M-104-34Q0-66 104-34L98-8Q0-40-98-8Z',N2,O(6))+C(0,-72,23,G,O(5))+T(0,-62,'U',30,N));
 else if(o.hair=='curly'){for(let i=0;i<9;i++){const a=PI+i*PI/8;s+=C(88*Math.cos(a),-22+84*sin(a),31,h)}s+=EL(0,-78,74,38,h)}
 else if(o.hair=='bun')s+=C(0,-126,38,h)+P('M-98 14Q-112-112 0-116Q112-112 98 14Q78-54 0-68Q-78-54-98 14Z',h)+C(0,-44,8,RD);
 else if(o.hair=='old')s+=P('M-100 4Q-122-70-58-88Q-80-40-84 4Z','#eee')+P('M100 4Q122-70 58-88Q80-40 84 4Z','#eee');
 else s+=P('M-98-8Q-108-122 6-124Q112-120 98-8Q88-50 62-62Q10-40-50-68Q-84-52-98-8Z',h);
 const by=o.mood=='sad'?[-44,-58]:o.mood=='wow'?[-74,-74]:[-52,-52];
 s+=L(`M-60 ${by[0]}Q-38 ${(by[0]+by[1])/2-10}-18 ${by[1]}`,h,10)+L(`M60 ${by[0]}Q38 ${(by[0]+by[1])/2-10} 18 ${by[1]}`,h,10);
 for(const q of[-38,38])s+=EL(q,-16,20*wd,24*wd*bl,'#fff',O(4))+(bl>.5?C(q+lx,-13,11*(o.mood=='wow'?.8:1),N)+C(q+lx+4,-18,4,'#fff'):'');
 s+=L('M-3 2Q-14 24 5 24','#0004',6)+EL(-62,30,16,10,'#FF6B5A55')+EL(62,30,16,10,'#FF6B5A55');
 if(o.mous)s+=P('M0 32Q-32 22-52 46Q-24 50 0 42Q24 50 52 46Q32 22 0 32Z',h);
 const my=o.mous?58:54;
 if(m>.08)s+=P(`M-32 ${my-6}Q0 ${my-12} 32 ${my-6}Q30 ${my+14+m*34} 0 ${my+16+m*36}Q-30 ${my+14+m*34}-32 ${my-6}Z`,'#6B1420',O(4))+P(`M-24 ${my-5}Q0 ${my-9} 24 ${my-5}L20 ${my+5}H-20Z`,'#fff')+EL(0,my+10+m*28,15,m*11,'#F47C7C');
 else s+=o.mood=='sad'?L(`M-24 ${my+10}Q0 ${my-8} 24 ${my+10}`,'#6B1420',7):P(`M-32 ${my-6}Q0 ${my+28} 32 ${my-6}Z`,'#fff',O(4));
 return s};
const person=(x,y,s,o,t)=>{const b=sin(t*5+(o.k||0))*3+(o.m||0)*-7,sk=o.skin||SK,sh=o.shirt||TL;let c='';if(o.check){for(let i=-3;i<4;i++)c+=L(`M${i*52} 150V1300`,'#fff5',9);for(let i=0;i<20;i++)c+=L(`M-190 ${190+i*56}H190`,'#fff5',9)}
 const id='c'+(o.k||0);
 let r=P('M-196 1300L-196 430Q-206 190-104 158Q0 132 104 158Q206 190 196 430V1300Z',sh,O())+(c?`<clipPath id="${id}"><path d="M-193 1300V430Q-202 193-104 162Q0 136 104 162Q202 193 193 430V1300Z"/></clipPath><g clip-path="url(#${id})">${c}</g>`:'')+P('M-38 80H38V150Q0 190-38 150Z',sk,O())+P('M-40 146L-66 168L-24 214L0 180L24 214L66 168L40 146Q0 186-40 146Z',o.col||'#fff',O(6));
 r+=g(0,b,1,sin(t*2.4+(o.k||0))*2.5+(o.tilt||0),head(o,t));
 if(o.phone)r+=L('M176 330Q262 250 150 70',N,72)+L('M176 330Q262 250 150 70',sh,58)+g(126,34+b,1,-8,R(-22,-66,44,132,12,N2,O(5)),C(16,14,30,sk,O(6)));
 if(o.up){const w=sin(t*9)*12;r+=g(-170,230,1,w,L('M0 0Q-70-60-66-170',N,72)+L('M0 0Q-70-60-66-170',sh,58)+C(-66,-190,38,sk,O()))+(o.phone?'':g(170,230,1,-w,L('M0 0Q70-60 66-170',N,72)+L('M0 0Q70-60 66-170',sh,58)+C(66,-190,38,sk,O())))}
 return g(x,y,s,0,r)};
const AH={k:1,shirt:TL,beard:1,skin:'#D59A6A'},BA={k:2,shirt:'#F2603C',check:1,hair:'curly',mous:1,skin:'#B87848',col:'#FFE7D6'},PI_={k:3,shirt:'#fff',hair:'cap',mous:1,skin:'#C98A5B',col:'#DCE6FF'};
const FOLK=[{k:4,hair:'bun',shirt:'#E8408A',skin:'#C98A5B'},{k:5,hair:'old',shirt:'#fff',skin:'#B87848',mous:1,hc:'#ddd'},{k:6,shirt:'#5B6CF0',skin:'#D9A273'},{k:7,hair:'bun',shirt:'#F5A623',skin:'#B87848'}];
const bust=(x,y,s,o,t)=>g(x,y,s,0,P('M-130 210Q-120 110 0 108Q120 110 130 210Z',o.shirt,O()),g(0,sin(t*6+o.k)*4,1,sin(t*3+o.k)*5,head(o,t)));
// share taxi, side view facing right; ppl = array of up to 4 folk (null = empty)
const car=(x,y,s,t,ppl=[],o={})=>{const b=o.stop?0:sin(t*22)*3,wx=[-205,215];let w='';const slots=[[-150,-150],[-58,-150],[58,-150],[142,-146]];
 let p='';slots.forEach((q,i)=>{const f=ppl[i];if(f)p+=bust(q[0],q[1]+(1-cl(f.a??1))*140,.44,f,t);else p+=R(q[0]-30,q[1]-22,56,120,20,'#B8C2D6')});
 for(const q of wx)w+=g(q,0,1,o.stop?0:t*800%360,C(0,0,58,'#20242F',O()),C(0,0,30,'#DDE3EC'),L('M-26 0H26M0-26V26','#8791A3',7));
 return g(x,y,s,0,EL(0,58,350,20,'#0004'),g(0,b,1,0,`<clipPath id="cw${o.id||0}"><path d="M-226-96L-172-206Q-160-226-136-226H100Q124-226 140-208L206-96Z"/></clipPath>`,P('M-226-96L-172-206Q-160-226-136-226H100Q124-226 140-208L206-96Z','#CFF1FF'),`<g clip-path="url(#cw${o.id||0})">${p}</g>`,P('M-250-92L-190-214Q-176-242-140-242H106Q134-242 154-220L236-96L318-78Q346-70 346-38V0Q346 14 330 14H-330Q-346 14-346-6V-60Q-346-88-316-92ZM-206-100H-10V-212H-134Q-152-212-160-198ZM12-100H184L130-202Q124-212 104-212H12Z',o.c||G,O(8)+' fill-rule="evenodd"'),R(-346,-46,690,20,0,N2),L('M0-94V10',N,5),R(-52,-74,44,11,5,N2),R(40,-74,44,11,5,N2),EL(330,-56,18,16,'#FFF6C9',O(5)),R(-346,-74,18,30,6,RD,O(4)),g(0,-262,1,0,R(-84,-32,168,46,12,'#fff',O(6)),T(0,4,'UniGo',38,N2))),w)};
const phone=(x,y,s,r,c,o={})=>g(x,y,s,r,R(-292,-592,584,1184,74,'#0005',"transform='translate(18 24)'"),R(-292,-592,584,1184,74,N,'stroke="#fff" stroke-width="5"'),`<clipPath id="ph"><rect x="-266" y="-566" width="532" height="1132" rx="52"/></clipPath><g clip-path="url(#ph)">${R(-266,-566,532,1132,0,o.bg||CR)}${c}</g>`,R(-60,-552,120,26,13,N));
const bar=(h,b)=>R(-266,-566,532,150,0,N2)+T(-226,-452,h,48,'#fff',{a:'start'})+(b||'');
const field=(y,ic,l,v,k)=>R(-234,y,468,108,24,'#fff',`stroke="${k>0&&k<1?G2:'#DCD6C6'}" stroke-width="5"`)+T(-196,y+70,ic,44,N,{a:'middle'})+T(-150,y+38,l,27,'#8A8F9C',{a:'start'})+(k>0?T(-150,y+84,[...new Intl.Segmenter('ta').segment(v)].map(a=>a.segment).slice(0,Math.ceil([...new Intl.Segmenter('ta').segment(v)].length*cl(k))).join(''),44,N,{a:'start',mw:360}):'');
const btn=(y,s,f,c,press=0,w=468)=>g(0,y+50,1-.07*press,0,R(-w/2,-50,w,104,30,'#0003','transform="translate(0 8)"'),R(-w/2,-50,w,104,30,f),T(0,18,s,50,c,{mw:w-50}));
const finger=(x,y,k)=>g(x,y+(1-k)*60,1,-18,P('M-20 0Q-20-30 0-30Q20-30 20 0V70Q62 66 66 100L58 190H-40L-66 110Q-60 84-20 104Z','#E0A878',O(7)));
const note=(t,at,ic,h,s,y=0,w=880)=>{const k=pop(t,at,.6);return g(540,y,k,k>=1?sin(t*46)*cl(1-(t-at-.6)/.7)*2.4:0,R(-w/2,-86,w,176,44,'#0004','transform="translate(8 14)"'),R(-w/2,-86,w,176,44,'#fff',O(7)),IM(ic,-w/2+28,-58,118,118),T(-w/2+172,-14,h,50,N,{a:'start'}),T(-w/2+172,50,s,38,'#5B6478',{a:'start'}))};
const map=(k,t)=>{let s=R(-300,-600,600,1200,0,'#E4F0DA');for(let i=0;i<7;i++)s+=L(`M-300 ${-480+i*170}L300 ${-520+i*170}`,'#fff',24);for(let i=0;i<4;i++)s+=L(`M${-230+i*150}-600V600`,'#fff',24);return s+R(-60,-330,110,100,12,'#A9DDA0')+R(90,40,110,110,12,'#A9DDA0')+R(-215,180,110,90,12,'#A8D8F5')};
const pinS=(x,y,s)=>g(x,y,s,0,EL(0,4,26,9,'#0004'),P('M0 0Q-62-74-62-118A62 62 0 1 1 62-118Q62-74 0 0Z',RD,O(7)),C(0,-118,24,'#fff'));
const conf=(t,n=70)=>{let s='';const c=[G,RD,TL,'#fff','#F2789F','#6FA8FF'];if(t<0)return'';for(let i=0;i<n;i++){const v=700+rnd(i)*1500,a=-PI*(.1+.8*rnd(i+99)),x=540+Math.cos(a)*v*.55*Math.min(t*1.2,1.8),y=1000+sin(a)*v*t*1.3+900*t*t*.75;s+=y<1960?g(x,y,1,t*400*(rnd(i+5)-.5)*3,R(-13,-8,26,16,3,c[i%6])):''}return s};
const coin=(x,y,s,r=0)=>g(x,y,s,r,C(0,0,46,G,O(6)),C(0,0,33,'none',`stroke="${G2}" stroke-width="5"`),T(0,17,'₹',50,N2));
const noteM=(x,y,s,r)=>g(x,y,s,r,R(-70,-38,140,76,8,'#7ED6A0',O(5)),C(0,0,24,'#E9FFF1'),T(0,13,'₹',36,'#137A41'));
const seat=(x,y,s,o,t)=>{const m=o.m||0,b=sin(t*4)*5-m*12,sq=1+m*.035,bl=(t%2.7)<.12?.1:1,sl=o.mood=='sad';
 return g(x,y,s,0,EL(0,300,250,26,'#0004'),`<g transform="translate(0 ${b}) rotate(${sin(t*2.2)*3+(o.tilt||0)}) scale(${1/sq} ${sq})">`,
 R(-70,-330,140,120,44,'#C23B32',O(8)),R(-34,-222,16,40,4,'#C9D1DE',O(4)),R(18,-222,16,40,4,'#C9D1DE',O(4)),P('M-168 170Q-206-196-110-196H110Q206-196 168 170Z','#E4483D',O(9)),P('M-116 150Q-140-150-76-150H76Q140-150 116 150Z','#F26A5B'),P('M-216 150Q-226 116-180 116H180Q226 116 216 150L200 250Q196 276 164 276H-164Q-196 276-200 250Z','#C23B32',O(9)),
 o.up?g(-176,40,1,sin(t*10)*14,L('M0 0Q-80-30-86-130',N,44)+L('M0 0Q-80-30-86-130','#E4483D',30)+C(-86,-146,27,'#fff',O(6)))+g(176,40,1,-sin(t*10)*14,L('M0 0Q80-30 86-130',N,44)+L('M0 0Q80-30 86-130','#E4483D',30)+C(86,-146,27,'#fff',O(6))):L('M-176 30Q-250 70-196 128',N,44)+L('M-176 30Q-250 70-196 128','#E4483D',30)+L('M176 30Q250 70 196 128',N,44)+L('M176 30Q250 70 196 128','#E4483D',30),
 [-52,52].map(q=>EL(q,-52,36,42*bl,'#fff',O(6))+(bl>.5?C(q+(o.look||0)*12,-46,19,N)+C(q+(o.look||0)*12+7,-54,7,'#fff'):'')+(sl?P(`M${q-42}-98H${q+42}V-58H${q-42}Z`,'#F26A5B')+L(`M${q-38}-58H${q+38}`,N,7):'')).join(''),
 sl?L('M-88-112L-30-126M88-112L30-126',N,11):L('M-88-112Q-56-136-26-114M88-112Q56-136 26-114',N,11),EL(-94,16,20,13,'#fff5'),EL(94,16,20,13,'#fff5'),
 m>.08?P(`M-48 16Q0 6 48 16Q44 ${44+m*52} 0 ${48+m*54}Q-44 ${44+m*52}-48 16Z`,'#6B1420',O(6))+P('M-36 17Q0 10 36 17L30 29H-30Z','#fff')+EL(0,40+m*42,22,m*16,'#FF9A9A'):sl?L('M-32 44Q0 20 32 44',N,9):P('M-46 16Q0 66 46 16Z','#fff',O(6)),'</g>')};
const logo=(y,s=1,t=9)=>g(540,y,s*pop(t,0,.6),0,R(-340,-98,680,196,48,'#0004','transform="translate(8 14)"'),R(-340,-98,680,196,48,'#fff',O(8)),IM('../unigo-logo.png',-300,-72,600,143));
const wm=()=>g(540,96,.38,0,R(-340,-98,680,196,60,'#fff'),IM('../unigo-logo.png',-300,-72,600,143));
