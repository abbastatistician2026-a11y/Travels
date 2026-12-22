# Best takes -> loud clean voice + original folk-drum music + effects -> $AD_DIR/<name>.wav and <name>_timeline.json
import json, os, glob, subprocess, numpy as np
W = os.environ['AD_DIR']; H = os.path.dirname(os.path.abspath(__file__)); SR = 48000; rng = np.random.default_rng(5)
GAP = {'q': .16, '': .2}; VO = float(os.environ.get('TEMPO', '1.0'))
def ff(src, af):
    r = subprocess.run(['ffmpeg', '-v', 'error', '-i', src, '-af', af, '-f', 'f32le', '-ac', '1', '-ar', str(SR), '-'], capture_output=True, check=True).stdout
    return np.frombuffer(r, np.float32).astype(float)
TRIM = 'silenceremove=start_periods=1:start_threshold=-45dB,areverse,silenceremove=start_periods=1:start_threshold=-45dB,areverse'
EQ = {  # rumble out, mud down, presence and air up, even level
 'ai': 'highpass=f=85,equalizer=f=260:t=q:w=1:g=-2.5,equalizer=f=3200:t=q:w=1:g=4,treble=g=4:f=7500,acompressor=threshold=-24dB:ratio=3.5:attack=5:release=90:makeup=4,acompressor=threshold=-12dB:ratio=6:attack=1:release=50',
 'ms': 'highpass=f=85,equalizer=f=280:t=q:w=1:g=-1.5,equalizer=f=3200:t=q:w=1:g=2.5,treble=g=3:f=7000,acompressor=threshold=-24dB:ratio=3:attack=5:release=90:makeup=4,acompressor=threshold=-12dB:ratio=6:attack=1:release=50'}
def active(x):
    n = 960; e = np.sqrt(np.array([(x[i:i+n]**2).mean() for i in range(0, len(x)-n, n)])); return np.sqrt((e[e > e.max()*.12]**2).mean())
def squeeze(x, lim=.22):  # shorten long pauses inside a line
    n = 480; e = np.array([np.abs(x[i:i+n]).max() for i in range(0, len(x), n)]); q = e < e.max()*.03; keep = np.ones(len(e), bool); i = 0
    while i < len(q):
        j = i
        while j < len(q) and q[j]: j += 1
        if j - i > lim*100: keep[i+int(lim*50):j-int(lim*50)] = False
        i = max(j, i+1)
    out = np.zeros(0); idx = np.flatnonzero(np.diff(np.r_[0, keep.astype(int), 0]))
    for a, b in zip(idx[::2], idx[1::2]):
        c = x[a*n:b*n].copy(); f = 240; c[:f] *= np.linspace(0, 1, min(f, len(c))); c[-f:] *= np.linspace(1, 0, min(f, len(c))); out = np.r_[out, c]
    return out
tt = lambda d: np.arange(int(d*SR))/SR
def pluck(f, d=.7, b=.996):
    p = int(SR/f); buf = rng.uniform(-1, 1, p); buf = (buf + np.roll(buf, 1))/2; out = []
    for _ in range(int(d*SR/p)+1): out.append(buf); buf = b*(buf + np.roll(buf, 1))/2
    y = np.concatenate(out)[:int(d*SR)]; return y*np.minimum(1, (d - tt(d))/.05)
def bar(f, d=.6): t = tt(d); return (np.sin(2*np.pi*f*t)*np.exp(-t/.18) + .35*np.sin(2*np.pi*4*f*t)*np.exp(-t/.04))*np.minimum(1, t/.002)
def bass(f, d=.3): t = tt(d); return np.tanh(2*np.sin(2*np.pi*f*t))*np.minimum(1, t/.005)*np.exp(-t/.16)
def dum(): t = tt(.4); return np.tanh(2.2*np.sin(2*np.pi*np.cumsum(62 + 95*np.exp(-t/.03))/SR))*np.exp(-t/.13)
def tak(f=420): t = tt(.12); return (np.sin(2*np.pi*f*t) + .6*np.sin(2*np.pi*f*1.59*t) + .8*rng.standard_normal(len(t))*np.exp(-t/.008))*np.exp(-t/.03)
def hiss(d=.05): t = tt(d); return np.diff(np.r_[0, rng.standard_normal(len(t))])*np.exp(-t/.014)
def clap(): t = tt(.22); n = np.diff(np.r_[0, rng.standard_normal(len(t))]); return n*(np.exp(-t/.05)*.7 + sum(np.exp(-np.abs(t-k)/.003) for k in (.0, .012, .024)))
def whoosh(d=.42):
    n = int(d*SR); x = rng.standard_normal(n); X = np.fft.rfft(x); f = np.fft.rfftfreq(n, 1/SR); y = np.fft.irfft(X*np.exp(-((f-1500)/1400)**2), n); return y/np.abs(y).max()*np.sin(np.pi*tt(d)/d)**2
def ding(): t = tt(1.1); return sum(np.sin(2*np.pi*f*t)*np.exp(-t/d) for f, d in ((1568, .45), (2093, .5), (3136, .2)))*np.minimum(1, t/.002)
def popp(): t = tt(.09); return np.sin(2*np.pi*np.cumsum(350 + 900*t/.09)/SR)*np.sin(np.pi*t/.09)
def boing(): t = tt(.6); return np.sin(2*np.pi*np.cumsum(180 + 120*np.sin(2*np.pi*9*t)*np.exp(-t/.3) + 160*t)/SR)*np.exp(-t/.25)
def boom(): t = tt(1.2); return np.sin(2*np.pi*np.cumsum(42 + 80*np.exp(-t/.07))/SR)*np.exp(-t/.4)
def put(b, x, at, g, pan=0):
    i = int(at*SR)
    if i < 0 or i >= b.shape[1]: return
    x = x[:b.shape[1]-i]; b[0, i:i+len(x)] += g*x*np.cos((pan+1)*np.pi/4)*1.414; b[1, i:i+len(x)] += g*x*np.sin((pan+1)*np.pi/4)*1.414
def reverb(b, wet=.16):
    n = int(.7*SR); N = b.shape[1]+n; o = b.copy()
    for c in (0, 1): ir = rng.standard_normal(n)*np.exp(-np.arange(n)/SR/.16); ir /= np.sqrt((ir**2).sum()); o[c] += wet*np.fft.irfft(np.fft.rfft(b[c], N)*np.fft.rfft(ir, N), N)[:b.shape[1]]
    return o
scores = {}
for f in glob.glob(f'{W}/scores_*.json'): scores.update(json.load(open(f)))
def best(k, ai, n):
    if not ai: return f'{W}/raw/{k}_0.mp3'
    c = [(v['match'] - .02*abs(n/v['sec']-12), f) for f, v in scores.items() if v['line'] == k and f.endswith('.wav')]
    s, f = max(c); print(k, os.path.basename(f), scores[f]['match']); return f
def build(name, spec):
    t = .25; sc = []; clips = []; L = spec['lines']
    for i, l in enumerate(L):
        ai = l['who'] in ('ahmad', 'seat'); src = best(f"{name}_{l['id']}", ai, len(l['say']))
        tune = f"rubberband=pitch=1.08:tempo={1.03*VO}:formant=shifted," if l['who'] == 'seat' else (f"rubberband=tempo={1.02*VO}," if ai else '')
        x = squeeze(ff(src, tune + TRIM + ',' + EQ['ai' if ai else 'ms'])); x *= .16/active(x)
        clips.append(x); sc.append(dict(l, v0=round(t, 3), v1=round(t+len(x)/SR, 3), wipe=not l['id'].endswith('q')))
        t += len(x)/SR + (.12 if l['id'].endswith('q') else .24)
    total = round(t + 1.9, 2); N = int(total*SR)
    for i, s in enumerate(sc): s['start'] = 0 if i == 0 else round(s['v0'] - .1, 3)
    for i, s in enumerate(sc): s['end'] = sc[i+1]['start'] if i+1 < len(sc) else total
    voice = np.zeros(N)
    for s, x in zip(sc, clips): i = int(s['v0']*SR); voice[i:i+len(x)] += x
    S = {s['id']: s for s in sc}; drop = S[spec['drop']]['start']
    # music: kuthu-style 6/8 drums, D mohanam scale
    bpm = 126; beat = 60/bpm; st = beat/3; m = np.zeros((2, N)); dr = np.zeros((2, N)); D = 293.66
    sca = [D*2**(k/12) for k in (0, 2, 4, 7, 9, 12, 14, 16, 19)]; roots = [73.4, 73.4, 98.0, 110.0]
    mel = [[4, None, 3, 2, None, 3, 4, None, 5, 4, None, None], [2, None, 3, 4, None, 3, 2, None, 1, 0, None, None], [3, None, 4, 5, None, 7, 6, None, 5, 4, None, None], [5, None, 4, 3, None, 2, 1, None, 2, 0, None, None]]
    KD, KT = dum(), [tak(420), tak(560)]; h = hiss(); cp = clap(); n0 = drop - np.ceil(drop/(st))*st
    for i in range(int((total-n0)/st)):
        at = n0 + i*st; j = int(round((at-drop)/st))
        if j < 0:  # sneaky comedy intro
            if j % 6 == 0: put(m, pluck(D/2*(1 if j % 12 else 1.335), .5), at, .5)
            if j % 6 == 3: put(m, bar(D*(1.5 if j % 12 == 3 else 1.26), .4), at, .22, .3)
            if j % 3 == 0: put(dr, h, at, .10)
            if j >= -6: put(dr, KT[j % 2], at, .12+.05*(j+6))
            continue
        k = j % 12; b = (j//12) % 4; phr = (j//48) % 2
        if k in (0, 5, 6, 9): put(dr, KD, at, .62 if k in (0, 6) else .4)
        if k in (2, 3, 8, 9, 11): put(dr, KT[k % 2], at, .26, -.25)
        if k in (3, 9): put(dr, cp, at, .13, .2)
        put(dr, h, at, .10 if k % 3 == 0 else .05, .4)
        if k in (0, 3, 6, 9): put(m, bass(roots[b]*(1 if k != 9 else 1.5)), at, .30)
        if k in (2, 5, 8, 11):
            for q, pn in ((0, -.6), (2, .6), (4, 0)): put(m, pluck(roots[b]*4*[1, 1, 1.26, 1, 1.5][q], .25), at, .13, pn)
        q = mel[b][k]
        if q is not None: put(m, pluck(sca[q], .7), at, .26, -.3); put(m, bar(sca[q]*(2 if phr else 1)), at, .16, .35)
    bed = reverb(m) + reverb(dr, .08); T = np.arange(N)/SR; bed *= np.clip((total-T)/1.4, 0, 1)
    ref = np.sqrt((bed[:, int(drop*SR):int((drop+20)*SR)]**2).mean()); bed *= .085/ref
    e = np.convolve(np.abs(voice), np.ones(4800)/4800, 'same'); on = np.clip(e/.04, 0, 1); on = np.convolve(on, np.ones(7200)/7200, 'same'); bed *= 1 - .68*on   # music steps back under the voice
    fx = np.zeros((2, N)); w = whoosh()
    for s in sc[1:]: put(fx, w if s['wipe'] else popp(), s['start']-(.2 if s['wipe'] else 0), .16)
    put(fx, boom(), drop, .5); put(fx, clap(), drop, .3)
    f = lambda k, r=0, a=0: S[k]['start'] + r*(S[k]['end']-S[k]['start']) + a
    if name == 'travel': dings = [f('pay', .55), f('cta', 0, .5)]; pops = [f('share', 0, .35+i*.4) for i in range(4)] + [f('pin', 0, .8)] + [f('rate', 0, a) for a in (.3, .95, 1.55)] + [f('fam', r) for r in (.02, .36, .68)] + [f('safe', .35, .28*i) for i in range(3)]; put(fx, boom(), f('safe', .72, .2), .4)
    else: dings = [f('alert', .5), f('arrive', .48, .25), f('share', .56, .8), f('cta', 0, .5)]; pops = [f('ride', r) for r in (.05, .25, .45)] + [f('share', 0, .35+.2*i) for i in range(3)] + [f('rate', .42), f('rate', .72, .1)] + [f('money', r) for r in (.02, .3, .6)]; put(fx, boing(), f('shock'), .3); put(fx, boom(), f('ride', .72), .35)
    for a in dings: put(fx, ding(), a, .10); put(fx, ding(), a+.16, .08)
    for a in pops: put(fx, popp(), a, .16)
    r = lambda x: 20*np.log10(np.sqrt((x**2).mean())+1e-9); vm = np.abs(voice) > .01
    print(f'{name}: {total}s  voice {r(voice[vm]):.1f} dB, music under it {r(bed[:, vm]):.1f} dB')
    mix = np.stack([voice, voice]) + bed + fx
    raw = f'{W}/{name}_mix.wav'; subprocess.run(['ffmpeg', '-y', '-v', 'error', '-f', 'f32le', '-ar', str(SR), '-ac', '2', '-i', '-', '-c:a', 'pcm_f32le', raw], input=(mix.T).astype(np.float32).tobytes(), check=True)
    def lufs(p): o = subprocess.run(['ffmpeg', '-hide_banner', '-i', p, '-af', 'ebur128=peak=true', '-f', 'null', '-'], capture_output=True, text=True).stderr.split('Summary')[-1]; return float(o.split('I:')[1].split()[0]), float(o.split('Peak:')[1].split()[0])
    gdb = -11 - lufs(raw)[0]
    for _ in range(4):  # loud master: -11 LUFS, peaks under about -2 dB so AAC never clips
        subprocess.run(['ffmpeg', '-y', '-v', 'error', '-i', raw, '-af', f'volume={gdb}dB,aresample=192000,alimiter=limit=0.76:attack=3:release=60:level=0,aresample={SR}', '-c:a', 'pcm_s16le', f'{W}/{name}.wav'], check=True)
        i, pk = lufs(f'{W}/{name}.wav'); gdb += -11 - i
    print(f'  master {i} LUFS, true peak {pk} dB')
    n = int(SR/30); mo = [float(np.sqrt((voice[k*n:(k+1)*n]**2).mean())) for k in range(N//n)]; top = np.percentile([x for x in mo if x > .01], 85); mo = [round(min(1, x/top), 2) for x in mo]
    json.dump({'total': total, 'scenes': sc, 'mouth': mo, 'beat': beat, 'beat0': drop}, open(f'{W}/{name}_timeline.json', 'w'), ensure_ascii=False)
for n, v in json.load(open(f'{H}/script.json')).items(): build(n, v)
