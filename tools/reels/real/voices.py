# every line with several voices; lively delivery comes from a slightly faster rate and small per-line changes
import asyncio,edge_tts,os,json,sys
P=os.environ['HTTPS_PROXY']; s=json.load(open('script.json')); L=[(f"{n}_{l['id']}",l) for n,x in s.items() for l in x]
V={'Bri':'en-US-BrianMultilingualNeural','Wil':'en-AU-WilliamMultilingualNeural','Hyu':'ko-KR-HyunsuMultilingualNeural','Val':'ta-IN-ValluvarNeural'}
sem=asyncio.Semaphore(6)
async def one(k,l,v):
    f=f'raw/{k}_{v}.mp3'
    if os.path.exists(f) and os.path.getsize(f)>3000: return
    async with sem:
        for i in range(5):
            try: await edge_tts.Communicate(l['say'],V[v],rate='+8%',proxy=P).save(f); return
            except Exception as e: await asyncio.sleep(2+i*2)
        print('FAILED',k,v)
async def m(): await asyncio.gather(*[one(k,l,v) for k,l in L for v in V])
asyncio.run(m()); print(len(os.listdir('raw')),'of',len(L)*len(V))
