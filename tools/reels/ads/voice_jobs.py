# Records all lines into $AD_DIR/raw: "ahmad"/"seat" with AI4Bharat Prakash (several takes), "bala"/"pilot" with Microsoft Valluvar.
import json, os, subprocess, sys
W = os.environ['AD_DIR']; H = os.path.dirname(os.path.abspath(__file__)); os.makedirs(f'{W}/raw', exist_ok=True)
D = "Prakash speaks in a very expressive, cheerful and energetic tone at a moderate pace. The recording is very high quality, the voice is very clear, loud and close, with no background noise."
sc = json.load(open(f'{H}/script.json')); jobs = []
seeds = [int(x) for x in os.environ.get('SEEDS', '7,21').split(',')]; only = os.environ.get('ONLY', '').split()
for n, v in sc.items():
    for l in v['lines']:
        k = f"{n}_{l['id']}"
        if only and k not in only: continue
        if l['who'] in ('ahmad', 'seat'):
            jobs += [{'out': f'{W}/raw/{k}_{s}.wav', 'text': l['say'], 'desc': D, 'seed': s, 'temp': .8} for s in seeds]
        else:
            rate, pitch = ('+10%', '+8Hz') if l['who'] == 'bala' else ('+8%', '-4Hz')
            c = ['edge-tts', '--voice', 'ta-IN-ValluvarNeural', f'--rate={rate}', f'--pitch={pitch}', '--text', l['say'], '--write-media', f'{W}/raw/{k}_0.mp3']
            if os.environ.get('HTTPS_PROXY'): c[1:1] = ['--proxy', os.environ['HTTPS_PROXY']]
            subprocess.run(c, check=True, capture_output=True)
for i in (0, 1): json.dump(jobs[i::2], open(f'{W}/jobs{i}.json', 'w'), ensure_ascii=False)
print(len(jobs), 'jobs')
