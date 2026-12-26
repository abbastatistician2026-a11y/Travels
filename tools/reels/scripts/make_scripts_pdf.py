import html,base64,io
from PIL import Image
from weasyprint import HTML
T='../../..'; e=html.escape
def img(p,w=600):
    a=Image.open(p).convert('RGB'); a.thumbnail((w,w*2)); b=io.BytesIO(); a.save(b,'JPEG',quality=88)
    return 'data:image/jpeg;base64,'+base64.b64encode(b.getvalue()).decode()
LOOK={
'Karthik':'a 26-year-old Tamil man, dark brown skin, short thick black hair with a side parting, thin moustache and light stubble, faded blue checked half-sleeve shirt, dark jeans, black backpack',
'Thatha':'a 70-year-old Tamil man, short white hair, white moustache, thin-framed glasses, white half-sleeve shirt, white veshti',
'Selvam':'a 52-year-old Tamil man, dark brown skin, short greying hair, thick grey moustache, khaki driver shirt with the sleeves folded',
'Ravi':'a 32-year-old Tamil man, dark brown skin, short black hair, short trimmed black beard, plain white cotton shirt with rolled sleeves'}
CAST={'Karthik':('Karthik.jpg','Passenger. Flying out for the first day of a new job. Nervous, fast talker.'),
'Thatha':('Thatha.jpg','Old man on the bus stand bench. Calm, and knows more about phones than anyone expects.'),
'Selvam':('Selvam-happy.jpg','Pilot. Talks to his car like it is his son.'),
'Ravi':('Ravi.jpg','Young Pilot, Selvam\'s friend. Likes to tease him.')}
BUS='a crowded small-town bus stand in Tamil Nadu in the late afternoon'
STAND='a roadside taxi stand in a Tamil Nadu town with a few white cars under a neem tree'
CAR='a plain white compact sedan without brand badges'
# (title, who, scene for Gemini, Tamil line, romanised, meaning, overlay added in editing)
A=[
('The hook','Karthik',f'Karthik stands at {BUS}. An over-full bus with men hanging at the door pulls away without him. Camera starts very close on his sweating face, then pulls back fast. He looks at his phone in panic.','ஐயோ! ஃப்ளைட்டுக்கு இன்னும் மூணு மணி நேரம் நாப்பது நிமிஷம் தான்!','Aiyo! Flight-ku innum moonu mani neram naapadhu nimisham dhaan!','Oh no! Only 3 hours 40 minutes left for my flight!','Big countdown 03:40'),
('No money for a full cab','Karthik',f'Karthik at {BUS}, just ends a phone call, holds up his thin wallet and looks into it, upset.','ஃபுல் காரா? என் பர்ஸ் தாங்காதுண்ணே!','Full car-aa? En purse thaangaadhunne!','A full car? My wallet cannot take it!','Countdown 03:32'),
('The surprise','Thatha',f'Thatha sits on a concrete bench at {BUS}, sipping tea, completely calm. He lowers his glasses and speaks to the young man beside the camera.','ஏன்டா பதறுற? UniGo-ல ஒரு சீட்டு மட்டும் போடு!','Yenda padhurra? UniGo-la oru seat mattum podu!','Why panic? Just book one seat on UniGo!','UniGo logo pops in'),
('Booking','Karthik',f'Karthik sits next to Thatha on the bench, taps his phone quickly, his face changes from worry to surprise. The phone screen is not visible to the camera.','ஏர்போர்ட்... ஒரு சீட்டு... ரேட்டு முன்னாடியே தெரியுதே!','Airport... oru seat... rate-u munnaadiye theriyudhe!','Airport... one seat... it shows the price first!','Real booking screen, 3 taps'),
('The wait','Karthik','Extreme close-up of Karthik biting his lip and staring at his phone. A phone alert sound. He jumps up from the bench with joy.','பைலட் ஒத்துக்கிட்டாரு! தாத்தா, வண்டி வருது!','Pilot othukittaaru! Thatha, vandi varudhu!','The Pilot accepted! Grandpa, the car is coming!','Countdown 03:25, green tick'),
('The car arrives','Selvam',f'{CAR} stops at {BUS}. Selvam, at the wheel on the right-hand side, smiles through the open window.','கார்த்திக் தம்பியா? ஏறுங்க, ஏர்போர்ட் போலாம்!','Karthik thambiya? Yerunga, airport polaam!','Are you Karthik? Get in, off to the airport!','Countdown 03:10'),
('On time','Karthik','Karthik with his backpack and a suitcase outside an airport departure entrance at dusk, out of breath and grinning, talking on his phone.','தாத்தா, டைமுக்கு வந்துட்டேன்! ஒரு சீட்டு, நோ டென்ஷன்!','Thatha, time-ku vandhutten! Oru seat, no tension!','Grandpa, I made it in time! One seat, no tension!','Countdown stops at 01:15'),
('The last laugh','Thatha',f'Back on the same bench at {BUS}. Thatha, phone to his ear, looks straight into the camera and raises one eyebrow.','நான் சொன்னேன்ல?','Naan sonnenla?','Didn\'t I tell you?','End card: logo, "ஒரு சீட்டு போதும்"')]
B=[
('The hook','Selvam',f'Selvam at {STAND}, bends close to the bonnet of his car ({CAR}) and whispers to it like to a child, patting it. Camera starts on the car, then finds his face.','என்ன ராசா, இன்னைக்கும் நீயும் நானும் சும்மா தானா?','Enna raasa, innaikkum neeyum naanum summa dhaana?','So my boy, are we both idle today as well?','"Trips today: 0"'),
('The worry','Selvam',f'Selvam sits in the open driver door at {STAND}, turns out an almost empty shirt pocket, sighs.','காலையில இருந்து ஒரு சவாரி இல்ல. வண்டி டியூ வேற வருது!','Kaalaiyila irundhu oru savaari illa. Vandi due vera varudhu!','Not one ride since morning, and the car instalment is due!','Calendar: due date circled'),
('The tease','Ravi',f'Selvam has leaned on the horn by mistake. Ravi, walking past with a tea glass at {STAND}, jumps and laughs.','அண்ணே, நீங்க கார திட்டுறீங்களா, அது உங்கள திட்டுதா?','Anne, neenga kaara thitturinga-laa, adhu ungala thittudhaa?','Are you scolding the car, or is it scolding you?','Horn sound'),
('The secret','Ravi',f'Ravi at {STAND} shows Selvam his phone as it rings with an alert. The screen is not visible to the camera.','UniGo Pilot-ல ட்ரிப் கேட்டு மெசேஜ் ஃபோனுக்கே வருது!','UniGo Pilot-la trip kettu message phone-ke varudhu!','On UniGo Pilot, trip requests come to your phone!','Real "Ride requests" screen'),
('Your price','Ravi','Close two-shot of Ravi explaining with one hand, Selvam listening closely with a raised eyebrow, beside the white car.','ரேட் பிடிச்சா ஓகே, இல்லன்னா உங்க ரேட்டை அனுப்புங்க!','Rate pidichaa okay, illanna unga rate-a anuppunga!','Like the price? Take it. If not, send your own!','"Quote" button highlighted'),
('Joining','Selvam','Selvam sits on a wooden bench under the neem tree, types on his phone with one finger, then looks up pleased.','பேரு, நம்பர், வண்டி விவரம்... அவ்ளோ தானா!','Peru, number, vandi vivaram... avlo dhaanaa!','Name, number, car details... that is all!','"UniGo checks, then approves"'),
('Empty seats','Ravi',f'Ravi points at the empty back seat of {CAR} through the open door and talks to Selvam.','ஊருக்கு போறப்ப காலி சீட்டு இருந்தா, அதையும் போடுங்க!','Oorukku porappo kaali seat irundhaa, adhaiyum podunga!','Going somewhere with empty seats? Post those too!','Real "My rides" screen'),
('The twist','Selvam','Morning. Selvam\'s phone rings with an alert. His eyes go wide, he pats the bonnet hard and jumps into the driver seat on the right-hand side.','ராசா, எழுந்திரு! ஏர்போர்ட் சவாரி வந்துருச்சு!','Raasaa, ezhundhiru! Airport savaari vandhuruchu!','Wake up, my boy! An airport ride has come!','Alert: "Airport, 1 seat" → then clip 6 of Ad 1 → end card "உங்க ரேட், உங்க நேரம்"')]
def prompt(c):
    t,w,sc,ta,ro,en,o=c
    who=[n for n in LOOK if n in sc or n==w]
    return (f"Vertical 9:16 video, 8 seconds, photorealistic, filmed handheld on a phone in Tamil Nadu, natural light. "
      +' '.join(f"{n} is {LOOK[n]}." for n in who)+" Keep each face exactly as in the attached picture. "
      +f"Scene: {sc} {w} says in loud, clear, natural spoken Tamil with accurate lip sync, only once: \"{ta}\" "
      +"Only men are visible and heard. Soft street sound, no music. No subtitles, no on-screen text, no logos.")
def table(S):
    return ''.join(f'<div class="c"><h4>Clip {i} · {e(c[0])} <span>{e(c[1])} · about {(i-1)*8}–{i*8} s</span></h4><p class="ta">{e(c[3])}</p><p class="ro">{e(c[4])}<br><b>{e(c[5])}</b></p><p class="ed">Added in editing: {e(c[6])}</p><div class="pr"><b>Gemini prompt</b><br>{e(prompt(c))}</div></div>' for i,c in enumerate(S,1))
def cast(ns):
    return '<div class="row">'+''.join(f'<div class="cast"><img src="{img("refs/"+CAST[n][0])}"><h4>{n}</h4><p>{e(CAST[n][1])}</p></div>' for n in ns)+'</div>'
def shots(k,steps):
    return '<div class="row">'+''.join(f'<div class="step"><img src="{img(f"{T}/docs/play-store/{k}/screenshot-{n}.png",500)}"><p><b>{i}.</b> {e(t)}</p></div>' for i,(n,t) in enumerate(steps,1))+'</div>'
def logo(k): return img(f'{T}/docs/play-store/{k}/icon-512.png',200)
css=f'''@font-face{{font-family:B;src:url(file://{T}/tools/reels/ads/BalooThambi2.ttf)}}
@page{{size:A4;margin:13mm;@bottom-right{{content:counter(page);font:9pt B;color:#777}}}}
body{{font:10.5pt/1.4 B;color:#14182b}}h1{{font-size:24pt;margin:0;color:#0A1128}}h2{{font-size:16pt;background:#0A1128;color:#E9BC55;padding:4px 12px;border-radius:8px;margin:0 0 10px}}h3{{font-size:13pt;margin:10px 0 6px;color:#8a6516}}h4{{margin:0;font-size:11.5pt}}h4 span{{font-weight:normal;color:#777;font-size:9.5pt}}p{{margin:3px 0}}
.pb{{break-before:page}}.row{{display:flex;gap:10px}}.cast,.step{{flex:1}}.cast img{{width:100%;height:65mm;object-fit:cover;border-radius:10px}}.step img{{width:100%;border-radius:10px}}.cast p,.step p{{font-size:9.5pt}}
.c{{border:1px solid #d9d4c6;border-radius:10px;padding:8px 10px;margin:0 0 8px;break-inside:avoid}}.ta{{font-size:13.5pt;color:#0A1128;font-weight:bold}}.ro{{font-size:9.5pt;color:#444}}.ed{{font-size:9.5pt;color:#8a6516}}.pr{{background:#f4f1e8;border-radius:8px;padding:6px 8px;font-size:9pt}}li{{margin:2px 0}}.ic{{width:18mm;float:right}}'''
body=f'''<h1>UniGo ad videos: two scripts</h1><p>For making in Gemini. Each ad is 8 clips of 8 seconds (about 64 s) plus a 4 s end card.</p>
<div class="row"><div class="cast"><h3>Ad 1: 3 hours 40 minutes</h3><p>A young man, a packed bus, a flight, a thin wallet, and a grandpa with the answer. A countdown stays on screen.</p></div><div class="cast"><h3>Ad 2: The driver who talks to his car</h3><p>No rides all day, until a friend shows him UniGo Pilot. It ends with the airport ride from Ad 1.</p></div></div>
<h3>Cast</h3>{cast(["Karthik","Thatha","Selvam","Ravi"])}
<h3>How to make the videos in Gemini</h3><ol><li>Open Gemini and choose video.</li><li>Attach the picture of each person in the clip (sent with this file).</li><li>Copy one prompt from the text file and paste it. Make one clip at a time, in order.</li><li>If a face changes or the Tamil sounds wrong, make that clip again.</li><li>Send the clips back to me. I will join them and add the countdown, app screens, captions, logo and end card.</li></ol>
<p class="ed">Logos and app screens are added in editing, because Gemini redraws them wrongly.</p>
<div class="pb"><img class="ic" src="{logo("passenger")}"><h2>UniGo: what it is and how to book</h2><p>A taxi booking app for Tamil Nadu, Puducherry and nearby states. Book one seat in a shared taxi and pay only for your seat, or take a full cab, an airport drop or a tour. You see the price first, or name your own. Pilots are checked by UniGo. Trips have live location, an SOS button and an e-ticket. Tamil and English.</p>
{shots("passenger",[(1,"Choose the kind of trip: share a seat or airport."),(2,"Enter from, to, date, time and seats. See the fare."),(3,"Book at that fare, or name your price."),(4,"A Pilot accepts. You get an alert, then track the trip.")])}
<p class="ed">A booking is a request until a Pilot accepts it, so the ad shows the wait and the yes. Do not add "instant" or "guaranteed".</p></div>
<div class="pb"><h2>Script 1: 3 hours 40 minutes</h2>{table(A)}</div>
<div class="pb"><img class="ic" src="{logo("pilot")}"><h2>UniGo Pilot: what it is and how to join</h2><p>An app for taxi drivers and car owners. Ride requests come to the phone. Accept the price or send your own. Post your own trip to fill empty seats. See earnings, costs and profit. To join, register with name, phone and car details; UniGo checks and approves.</p>
{shots("pilot",[(2,"See requests and accept, or send your price."),(1,"Your confirmed trips, with navigation."),(4,"Offer a ride and fill empty seats."),(3,"See money earned and spent.")])}
<p class="ed">The ad makes no promise about how much a Pilot will earn.</p></div>
<div class="pb"><h2>Script 2: The driver who talks to his car</h2>{table(B)}</div>'''
HTML(string=f'<meta charset="utf-8"><style>{css}</style>{body}').write_pdf('UniGo-Ad-Scripts.pdf')
txt=''
for name,S in (('AD 1: UniGo',A),('AD 2: UniGo Pilot',B)):
    for i,c in enumerate(S,1):
        who=sorted({n for n in LOOK if n in c[2] or n==c[1]})
        txt+=f"===== {name} | CLIP {i} of 8 | attach: {', '.join(who)} =====\n{prompt(c)}\n\n"
open('UniGo-Gemini-prompts.txt','w').write(txt)
