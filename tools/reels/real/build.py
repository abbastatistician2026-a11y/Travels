# Voices + soft music -> <name>.wav, <name>_timeline.json; photos -> render size.  AD_DIR=<work> python build.py audio|photos
import json, os, sys, glob, subprocess, numpy as np
W = os.environ['AD_DIR']; H = os.path.dirname(os.path.abspath(__file__)); SR = 48000; rng = np.random.default_rng(3); SPEC = json.load(open(f"{H}/{os.environ.get('SCRIPT', 'script.json')}"))  # SCRIPT=script2.json for the second pair
def sh(a, **k): return subprocess.run(a, capture_output=True, check=True, **k).stdout
def ff(p, af): return np.frombuffer(sh(['ffmpeg', '-v', 'error', '-i', p, '-af', af, '-f', 'f32le', '-ac', '1', '-ar', str(SR), '-']), np.float32).astype(float)
TRIM = 'silenceremove=start_periods=1:start_threshold=-48dB,areverse,silenceremove=start_periods=1:start_threshold=-48dB,areverse,silenceremove=stop_periods=-1:stop_duration=0.38:stop_threshold=-42dB'
VOX = ('highpass=f=110,equalizer=f=220:t=q:w=1:g=-4,equalizer=f=1500:t=q:w=1:g=3,equalizer=f=2900:t=q:w=0.9:g=6,treble=g=2:f=7500,'
       'acompressor=threshold=-26dB:ratio=4:attack=3:release=90:makeup=8,alimiter=limit=0.5:attack=2:release=60:level=0')  # clear on small phone speakers
LAST = {'travel': '11', 'pilot': '12'}  # time has passed before this line
CAST = {'friend': 'Bri', 'ahmad': 'Wil', 'murugan': 'Val', 'card': 'Val', 'dad': 'Dad', 'selvam': 'Wil', 'airport:ahmad': 'Bri', 'stand:ahmad': 'Bri'}
def active(x): n = 960; e = np.sqrt([(x[i:i+n]**2).mean() for i in range(0, len(x)-n, n)]); return np.sqrt((e[e > e.max()*.12]**2).mean())
tt = lambda d: np.arange(int(d*SR))/SR
def box(x, n): c = np.cumsum(np.r_[np.zeros(n//2+1), x, np.zeros(n-n//2-1)]); return (c[n:]-c[:-n])/n if n > 1 else x
def pluck(f, d=2.2):
    p = int(SR/f); b = rng.uniform(-1, 1, p); b = np.convolve(np.r_[b, b, b], np.ones(7)/7, 'same')[p:2*p]; o = []
    for _ in range(int(d*SR/p)+1): o.append(b); b = .4985*(b+np.roll(b, 1))
    return np.concatenate(o)[:int(d*SR)]*np.minimum(1, (d-tt(d))/.4)
def pad(f, d): t = tt(d); return sum(np.sin(2*np.pi*f*k*(1+q)*t+k+q*900)/k**1.8 for k in (1, 2, 3) for q in (-.0015, .0015))*np.minimum(1, t/1.2)*np.minimum(1, (d-t)/1.2)
def put(b, x, at, g, pan=0):
    i = int(at*SR); x = x[:max(0, b.shape[1]-i)]; b[0, i:i+len(x)] += g*x*np.cos((pan+1)*np.pi/4)*1.41; b[1, i:i+len(x)] += g*x*np.sin((pan+1)*np.pi/4)*1.41
def pick(k, who): return glob.glob(f"{W}/raw/{k}_{CAST.get(k.split('_')[0]+':'+who) or CAST[who]}.*")[0]
def lowp(x, n): return box(box(x, n), n)
def bell(f, d=.9): z = tt(d); return (np.sin(2*np.pi*f*z)+.5*np.sin(2*np.pi*f*2.01*z)*np.exp(-z*5))*np.exp(-z*6)*np.minimum(1, z/.004)
def scene_sound(name, S, N, room):  # night crickets / day birds, car, notification, taps
    T = np.arange(N)/SR; fx = np.zeros(N); at = {s['id']: s for s in S}
    def add(x, t, g): i = int(t*SR); x = x[:max(0, N-i)]; fx[i:i+len(x)] += g*x
    if name == 'airport':
        a, c = at['9']['start'], at['11']['start']; out = np.clip((T-a+.3)/.3, 0, 1)*np.clip((c-T)/.3, 0, 1)
        cr = np.sin(2*np.pi*4300*T)*np.clip(np.sin(2*np.pi*22*T), 0, 1)*np.clip(np.sin(2*np.pi*1.4*T)*3, 0, 1); room = room*.8+.004*cr*(.25+out)
        d = 2.6; z = tt(d); eng = lowp(rng.standard_normal(len(z)), 60)*8+.5*sum(np.sin(2*np.pi*f*z*(1-.12*z/d)) for f in (62, 93, 124, 186)); add(eng*np.minimum(1, z/1.2)*np.clip((d-z)/.5, 0, 1), a-.9, .05)
        z = tt(.25); th = lowp(rng.standard_normal(len(z)), 90)*np.exp(-z*26)*9; add(th, at['10']['start']-.1, .16); add(th, at['10']['end']-.25, .16)
        d = at['11']['v0']-c+.6; z = tt(d); add(lowp(rng.standard_normal(len(z)), 110)*7*np.minimum(1, z/.5)*np.clip((d-z)/.8, 0, 1), c, .07)
    for s in S:
        if s.get('fx') == 'ding':
            p = s['start']+(max(1.05, (s['end']-s['start'])*.3)+.2 if s.get('app') else .15)
            for k, f in enumerate((1318, 1760, 2093)): add(bell(f), p+k*.11, .05)
        elif s.get('app'):
            p = s['start']+max(1.05, (s['end']-s['start'])*.3); z = tt(.03); add(rng.standard_normal(len(z))*np.exp(-z*220), p, .03)
    return room, fx
def audio():
    for name, L in SPEC.items():
        t, S, C = .5, [], []; v2 = name in ('airport', 'stand')
        for i, l in enumerate(L):
            f = pick(f"{name}_{l['id']}", 'card' if l.get('card') else l['who']); x = ff(f, TRIM+','+('treble=g=5:f=1800,' if '_Dad' in f else '')+VOX); x *= .15/active(x) if not v2 else .1/active(np.fft.irfft(np.fft.rfft(x)*(np.fft.rfftfreq(len(x), 1/SR) > 700), len(x))); d = len(x)/SR; print(name, l['id'], os.path.basename(f), round(d, 1))
            t += l.get('pre', 0); nx = L[i+1] if i+1 < len(L) else None; gap = 0 if nx is None else .8 if nx.get('card') else .7 if nx['id'] == LAST.get(name) else .12 if len(l['say']) < 34 else .24
            S.append(dict(l, v0=round(t, 3), v1=round(t+d, 3), soft=bool(l.get('card')) or l['id'] == LAST.get(name) or bool(l.get('pre')))); C.append(x); t += d+gap+l.get('post', 0)
        total = round(t+3.2, 2); N = int(total*SR); v = np.zeros(N)
        for i, (s, x) in enumerate(zip(S, C)):
            a = int(s['v0']*SR); v[a:a+len(x)] += x; s['start'] = 0 if i == 0 else round(s['v0']-s.get('pre', 0)-(.5 if s['soft'] else .1), 3)
        for i, s in enumerate(S): s['end'] = S[i+1]['start'] if i+1 < len(S) else total
        m = np.zeros((2, N)); b = 60/(104 if name == 'stand' else 76 if name == 'airport' else 88); ch = [[98, 196, 246.9, 293.7, 392], [73.4, 185, 220, 293.7, 370], [82.4, 164.8, 246.9, 329.6, 392], [65.4, 164.8, 196, 261.6, 329.6]]
        if v2: ch = [[110, 220, 277.2, 329.6, 440], [92.5, 185, 220, 277.2, 440], [73.4, 185, 220, 293.7, 370], [82.4, 207.7, 246.9, 329.6, 415.3]]
        for i in range(int(total/b/4)+1):
            c = ch[i % 4]; t0 = i*4*b
            for q in c[1:4]: put(m, pad(q, 4*b+1.2), t0, .05, rng.uniform(-.5, .5))
            put(m, pad(c[0], 4*b+1), t0, .09)
            for k, q in enumerate([0, 2, 3, 4, 3, 2, 3, 1]): put(m, pluck(c[q]), t0+k*b/2+rng.uniform(0, .012), .3*rng.uniform(.8, 1.1), -.35 if k % 2 else .35)
            if name == 'stand':
                for k in range(8):
                    z = tt(.16); put(m, np.sin(2*np.pi*(70+60*np.exp(-z*40))*z*(1 if k % 4 == 0 else 2.6))*np.exp(-z*(18 if k % 4 == 0 else 34)), t0+k*b/2, .3 if k % 4 == 0 else .13 if k in (3, 6) else .05)
        n = int(1.6*SR)
        for c in (0, 1): ir = rng.standard_normal(n)*np.exp(-np.arange(n)/SR/.38); ir /= np.sqrt((ir**2).sum()); m[c] += .3*np.fft.irfft(np.fft.rfft(m[c], N+n)*np.fft.rfft(ir, N+n), N+n)[:N]
        m *= (.024 if v2 else .03)/np.sqrt((m**2).mean()); T = np.arange(N)/SR; m *= np.clip(T/.8, 0, 1)*np.clip((total-T)/2, 0, 1)
        on = box(np.clip(box(np.abs(v), 7200)/.03, 0, 1), 19200); m *= 1-.65*on
        room = rng.standard_normal(N); room = np.convolve(room, np.ones(90 if name == 'travel' else 30)/(90 if name == 'travel' else 30), 'same'); room *= .011*(1+.25*np.sin(2*np.pi*.13*np.arange(N)/SR))/np.sqrt((room**2).mean())  # soft room tone so the voices never sit in dead silence
        if v2: room, fx = scene_sound(name, S, N, room)
        else: fx = 0
        if name in ('pilot', 'stand'):
            for at in np.arange(1.5, total-4, 3.7):
                for j in range(3): z = tt(.09); at2 = int((at+j*.14+rng.uniform(0, .5))*SR); room[at2:at2+len(z)] += .012*np.sin(2*np.pi*(3400+900*np.sin(2*np.pi*14*z))*z)*np.sin(np.pi*z/.09)
        subprocess.run(['ffmpeg', '-y', '-v', 'error', '-f', 'f32le', '-ar', str(SR), '-ac', '2', '-i', '-', '-c:a', 'pcm_f32le', f'{W}/{name}_mix.wav'], input=(np.stack([v+room+fx, v+room+fx])+m).T.astype(np.float32).tobytes(), check=True)
        lu = lambda p: float(subprocess.run(['ffmpeg', '-hide_banner', '-i', p, '-af', 'ebur128', '-f', 'null', '-'], capture_output=True, text=True).stderr.split('Summary')[-1].split('I:')[1].split()[0])
        g = -8.5-lu(f'{W}/{name}_mix.wav')
        for _ in range(3): sh(['ffmpeg', '-y', '-v', 'error', '-i', f'{W}/{name}_mix.wav', '-af', f'volume={g}dB,aresample=96000,alimiter=limit=0.89:attack=3:release=50:level=0,aresample=48000', '-c:a', 'pcm_s16le', f'{W}/{name}.wav']); q = lu(f'{W}/{name}.wav'); g += -8.5-q
        print(name, total, 's', q, 'LUFS'); json.dump({'total': total, 'scenes': S}, open(f'{W}/{name}_timeline.json', 'w'), ensure_ascii=False)
def photos():
    from PIL import Image, ImageFilter
    for f in glob.glob(f'{W}/img/*.png'): Image.open(f).convert('RGB').resize((1440, 2560), Image.LANCZOS).save(f[:-4]+'_x.jpg', quality=95)
{'audio': audio, 'photos': photos}[sys.argv[1]]()
