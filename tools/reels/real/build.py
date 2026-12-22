# Voices + soft music -> <name>.wav, <name>_timeline.json; depth maps for the camera move.  AD_DIR=<work> python build.py audio|depth
import json, os, sys, glob, subprocess, numpy as np
W = os.environ['AD_DIR']; H = os.path.dirname(os.path.abspath(__file__)); SR = 48000; rng = np.random.default_rng(3); SPEC = json.load(open(f'{H}/script.json'))
def sh(a, **k): return subprocess.run(a, capture_output=True, check=True, **k).stdout
def ff(p, af): return np.frombuffer(sh(['ffmpeg', '-v', 'error', '-i', p, '-af', af, '-f', 'f32le', '-ac', '1', '-ar', str(SR), '-']), np.float32).astype(float)
TRIM = 'silenceremove=start_periods=1:start_threshold=-48dB,areverse,silenceremove=start_periods=1:start_threshold=-48dB,areverse,silenceremove=stop_periods=-1:stop_duration=0.38:stop_threshold=-42dB'
VOX = 'highpass=f=75,equalizer=f=250:t=q:w=1:g=-1.5,equalizer=f=3500:t=q:w=1:g=2,treble=g=2:f=8000,acompressor=threshold=-22dB:ratio=2.2:attack=10:release=140:makeup=3'  # gentle: keep the life in the voice
def active(x): n = 960; e = np.sqrt([(x[i:i+n]**2).mean() for i in range(0, len(x)-n, n)]); return np.sqrt((e[e > e.max()*.12]**2).mean())
tt = lambda d: np.arange(int(d*SR))/SR
def pluck(f, d=2.2):
    p = int(SR/f); b = rng.uniform(-1, 1, p); b = np.convolve(np.r_[b, b, b], np.ones(7)/7, 'same')[p:2*p]; o = []
    for _ in range(int(d*SR/p)+1): o.append(b); b = .4985*(b+np.roll(b, 1))
    return np.concatenate(o)[:int(d*SR)]*np.minimum(1, (d-tt(d))/.4)
def pad(f, d): t = tt(d); return sum(np.sin(2*np.pi*f*k*(1+q)*t+k+q*900)/k**1.8 for k in (1, 2, 3) for q in (-.0015, .0015))*np.minimum(1, t/1.2)*np.minimum(1, (d-t)/1.2)
def put(b, x, at, g, pan=0):
    i = int(at*SR); x = x[:max(0, b.shape[1]-i)]; b[0, i:i+len(x)] += g*x*np.cos((pan+1)*np.pi/4)*1.41; b[1, i:i+len(x)] += g*x*np.sin((pan+1)*np.pi/4)*1.41
def pick(k):
    sc = {}
    for f in glob.glob(f'{W}/scores*.json'): sc.update(json.load(open(f)))
    c = [f for f in sorted(glob.glob(f'{W}/raw/{k}_*.*'))]; return max(c, key=lambda f: sc.get(f, {}).get('match', 0))
def audio():
    for name, L in SPEC.items():
        t, S, C = .5, [], []
        for i, l in enumerate(L):
            f = pick(f"{name}_{l['id']}"); x = ff(f, TRIM+','+VOX); x *= .15/active(x); d = len(x)/SR; print(name, l['id'], os.path.basename(f), round(d, 1))
            nx = L[i+1] if i+1 < len(L) else None; gap = 0 if nx is None else .85 if nx['who'] == 'voice' or nx['id'] == '-' else .16 if nx['who'] == l['who'] else .14 if len(l['say']) < 30 else .3
            S.append(dict(l, v0=round(t, 3), v1=round(t+d, 3), soft=l['id'] in ('-', 'v1', '-'))); C.append(x); t += d+gap
        total = round(t+3.2, 2); N = int(total*SR); v = np.zeros(N)
        for i, (s, x) in enumerate(zip(S, C)):
            a = int(s['v0']*SR); v[a:a+len(x)] += x; s['start'] = 0 if i == 0 else round(s['v0']-(.5 if s['soft'] and s['id'] != '-' else .1), 3)
        for i, s in enumerate(S): s['end'] = S[i+1]['start'] if i+1 < len(S) else total
        m = np.zeros((2, N)); b = 60/88; ch = [[98, 196, 246.9, 293.7, 392], [73.4, 185, 220, 293.7, 370], [82.4, 164.8, 246.9, 329.6, 392], [65.4, 164.8, 196, 261.6, 329.6]]
        for i in range(int(total/b/4)+1):
            c = ch[i % 4]; t0 = i*4*b
            for q in c[1:4]: put(m, pad(q, 4*b+1.2), t0, .05, rng.uniform(-.5, .5))
            put(m, pad(c[0], 4*b+1), t0, .09)
            for k, q in enumerate([0, 2, 3, 4, 3, 2, 3, 1]): put(m, pluck(c[q]), t0+k*b/2+rng.uniform(0, .012), .3*rng.uniform(.8, 1.1), -.35 if k % 2 else .35)
        n = int(1.6*SR)
        for c in (0, 1): ir = rng.standard_normal(n)*np.exp(-np.arange(n)/SR/.38); ir /= np.sqrt((ir**2).sum()); m[c] += .3*np.fft.irfft(np.fft.rfft(m[c], N+n)*np.fft.rfft(ir, N+n), N+n)[:N]
        m *= .05/np.sqrt((m**2).mean()); T = np.arange(N)/SR; m *= np.clip(T/.8, 0, 1)*np.clip((total-T)/2, 0, 1)
        on = np.convolve(np.clip(np.convolve(np.abs(v), np.ones(7200)/7200, 'same')/.03, 0, 1), np.ones(19200)/19200, 'same'); m *= 1-.6*on
        room = rng.standard_normal(N); room = np.convolve(room, np.ones(90 if name == 'travel' else 30)/(90 if name == 'travel' else 30), 'same'); room *= .011*(1+.25*np.sin(2*np.pi*.13*np.arange(N)/SR))/np.sqrt((room**2).mean())  # soft room tone so the voices never sit in dead silence
        if name == 'pilot':
            for at in np.arange(1.5, total-4, 3.7):
                for j in range(3): z = tt(.09); at2 = int((at+j*.14+rng.uniform(0, .5))*SR); room[at2:at2+len(z)] += .012*np.sin(2*np.pi*(3400+900*np.sin(2*np.pi*14*z))*z)*np.sin(np.pi*z/.09)
        subprocess.run(['ffmpeg', '-y', '-v', 'error', '-f', 'f32le', '-ar', str(SR), '-ac', '2', '-i', '-', '-c:a', 'pcm_f32le', f'{W}/{name}_mix.wav'], input=(np.stack([v+room, v+room])+m).T.astype(np.float32).tobytes(), check=True)
        lu = lambda p: float(subprocess.run(['ffmpeg', '-hide_banner', '-i', p, '-af', 'ebur128', '-f', 'null', '-'], capture_output=True, text=True).stderr.split('Summary')[-1].split('I:')[1].split()[0])
        g = -10.5-lu(f'{W}/{name}_mix.wav')
        for _ in range(3): sh(['ffmpeg', '-y', '-v', 'error', '-i', f'{W}/{name}_mix.wav', '-af', f'volume={g}dB,aresample=192000,alimiter=limit=0.7:attack=4:release=80:level=0,aresample=48000', '-c:a', 'pcm_s16le', f'{W}/{name}.wav']); q = lu(f'{W}/{name}.wav'); g += -10.5-q
        print(name, total, 's', q, 'LUFS'); json.dump({'total': total, 'scenes': S}, open(f'{W}/{name}_timeline.json', 'w'), ensure_ascii=False)
def depth():
    from transformers import pipeline; from PIL import Image, ImageFilter
    p = pipeline('depth-estimation', 'depth-anything/Depth-Anything-V2-Small-hf')
    for f in glob.glob(f'{W}/img/*.png'):
        if f.endswith('_d.png') or os.path.exists(f[:-4]+'_d.png'): continue
        im = Image.open(f).convert('RGB'); p(im)['depth'].resize((384, 680)).filter(ImageFilter.MaxFilter(5)).filter(ImageFilter.GaussianBlur(5)).save(f[:-4]+'_d.png'); im.resize((1536, 2720), Image.LANCZOS).save(f[:-4]+'_x.jpg', quality=95)
{'audio': audio, 'depth': depth}[sys.argv[1]]()
