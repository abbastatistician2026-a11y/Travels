# Listens to every take with Whisper and scores it against the script -> $AD_DIR/scores_<part>.json   usage: pick_takes.py part parts
import json, os, sys, glob, re, difflib, subprocess, numpy as np, torch
from transformers import WhisperProcessor, WhisperForConditionalGeneration
W = os.environ['AD_DIR']; H = os.path.dirname(os.path.abspath(__file__)); part, parts = map(int, sys.argv[1:3]); torch.set_num_threads(2)
M = 'openai/whisper-large-v3-turbo'; p = WhisperProcessor.from_pretrained(M); m = WhisperForConditionalGeneration.from_pretrained(M).eval()
say = {f"{n}_{l['id']}": l['say'] for n, v in json.load(open(f'{H}/script.json')).items() for l in v['lines']}
norm = lambda s: re.sub('[ாிீுூெேைொோௌ்]', '', re.sub(r'[\s\W]', '', re.sub('ற', 'ர', re.sub('[ணன]', 'ந', re.sub('[ளழ]', 'ல', s)))), flags=re.A)
cons = lambda s: ''.join(c for c in s.replace('ற', 'ர').replace('ண', 'ந').replace('ன', 'ந').replace('ள', 'ல').replace('ழ', 'ல').replace('ச', 'ஸ').replace('ஜ', 'ஸ') if 'அ' <= c <= 'ஹ')
fn = f'{W}/scores_{part}.json'; out = json.load(open(fn)) if os.path.exists(fn) else {}
for f in sorted(glob.glob(f'{W}/raw/*.*'))[part::parts]:
    k, s = os.path.basename(f).rsplit('.', 1)[0].rsplit('_', 1)
    if f in out or k not in say: continue
    a = np.frombuffer(subprocess.run(['ffmpeg', '-v', 'error', '-i', f, '-f', 'f32le', '-ac', '1', '-ar', '16000', '-'], capture_output=True).stdout, np.float32)
    x = p(a, sampling_rate=16000, return_tensors='pt')
    with torch.no_grad(): t = p.batch_decode(m.generate(x.input_features, language='ta', task='transcribe', max_new_tokens=160), skip_special_tokens=True)[0]
    r = difflib.SequenceMatcher(None, cons(say[k]), cons(t), autojunk=False).ratio()
    out[f] = {'line': k, 'match': round(r, 3), 'sec': round(len(a) / 16000, 2), 'heard': t.strip()}
    print(os.path.basename(f), out[f]['match'], out[f]['sec'], t.strip(), flush=True)
    json.dump(out, open(fn, 'w'), ensure_ascii=False, indent=1)
