# Builds the voice timeline, an original synthesized music bed, SFX and ducking -> <name>.wav + <name>_timeline.json
import json, subprocess, sys
import numpy as np

SR = 48000
LEAD, GAP, TAIL = 0.35, 0.22, 1.7
rng = np.random.default_rng(7)

def load(path):
    raw = subprocess.run(['ffmpeg', '-v', 'error', '-i', path, '-f', 'f32le', '-ac', '1', '-ar', str(SR), '-'], capture_output=True, check=True).stdout
    return np.frombuffer(raw, dtype=np.float32).astype(np.float64)

def env(n, a, d):  # attack/decay envelope in samples
    t = np.arange(n) / SR
    return np.minimum(1, t / max(a, 1e-4)) * np.exp(-t / d)

def onepole_lp(x, fc):
    a = np.exp(-2 * np.pi * fc / SR); y = np.empty_like(x); s = 0.0
    # vectorised via lfilter-like loop in chunks (scipy may be missing)
    for i in range(len(x)):
        s = (1 - a) * x[i] + a * s; y[i] = s
    return y

def note(f, dur, kind='pluck'):
    n = int(dur * SR); t = np.arange(n) / SR
    if kind == 'pluck':
        w = np.sin(2*np.pi*f*t) + .35*np.sin(2*np.pi*2*f*t) + .12*np.sin(2*np.pi*3*f*t)
        return w * env(n, .004, .22)
    if kind == 'bass':
        w = np.tanh(1.6*(np.sin(2*np.pi*f*t) + .3*np.sin(2*np.pi*2*f*t)))
        return w * env(n, .006, .28)
    if kind == 'pad':
        w = sum(np.sin(2*np.pi*f*h*t + h) / h for h in range(1, 6)) + sum(np.sin(2*np.pi*f*1.004*h*t) / h for h in range(1, 4))
        e = np.minimum(1, t / .5) * np.minimum(1, (dur - t) / .4).clip(0)
        return w * e

def kick():
    n = int(.32 * SR); t = np.arange(n) / SR
    f = 45 + 95 * np.exp(-t / .045); ph = 2*np.pi*np.cumsum(f) / SR
    return np.sin(ph) * np.exp(-t / .16) + .3*rng.standard_normal(n)*np.exp(-t/.004)

def noise_hit(dur, decay, hp=True):
    n = int(dur * SR); x = rng.standard_normal(n)
    if hp: x = np.diff(np.concatenate([[0], x]))
    return x * env(n, .001, decay)

def whoosh(dur=.45):
    n = int(dur * SR); t = np.arange(n) / SR; x = rng.standard_normal(n)
    y = np.zeros(n); s = 0.0
    for i in range(n):  # sweeping lowpass
        fc = 300 + 5000 * (t[i] / dur); a = np.exp(-2*np.pi*fc/SR); s = (1-a)*x[i] + a*s; y[i] = s
    return y * np.sin(np.pi * t / dur) ** 2

def impact():
    n = int(1.4 * SR); t = np.arange(n) / SR
    boom = np.sin(2*np.pi*(38 + 60*np.exp(-t/.08))*t) * np.exp(-t / .5)
    return boom + .25 * onepole_lp(rng.standard_normal(n), 1800) * np.exp(-t / .25)

def tick():
    n = int(.05 * SR); t = np.arange(n) / SR
    return np.sin(2*np.pi*2400*t) * np.exp(-t / .006) + .5*np.sin(2*np.pi*1200*t)*np.exp(-t/.01)

def ding():
    n = int(1.2 * SR); t = np.arange(n) / SR
    return sum(np.sin(2*np.pi*f*t) * np.exp(-t / d) for f, d in [(1318.5, .6), (1975.5, .4), (2637, .25)])

def add(buf, x, at, g=1.0):
    i = int(at * SR)
    if i >= len(buf): return
    x = x[:len(buf) - i]; buf[i:i+len(x)] += g * x

def build(name, drop_id):
    d = json.load(open('durs.json'))[name]
    clips = [load(f"{name}/{x['id']}.wav") for x in d]
    t = LEAD; sched = []
    for x, c in zip(d, clips):
        sched.append({'id': x['id'], 'v0': round(t, 3), 'v1': round(t + len(c)/SR, 3), 'marks': [round(t + m, 3) for m in x['marks']]})
        t += len(c) / SR + GAP
    total = round(t - GAP + TAIL, 2)
    for i, s in enumerate(sched):
        s['start'] = 0.0 if i == 0 else round(s['v0'] - GAP / 2, 3)
    for i, s in enumerate(sched):
        s['end'] = sched[i+1]['start'] if i + 1 < len(sched) else total
    N = int(total * SR)
    voice = np.zeros(N)
    for s, c in zip(sched, clips): add(voice, c, s['v0'])

    # ---- music: 112 BPM, G - D - Em - C ----
    bpm = 112; beat = 60 / bpm; drop = next(s['start'] for s in sched if s['id'] == drop_id)
    chords = [[196.0, 246.9, 293.7], [146.8, 185.0, 220.0], [164.8, 196.0, 246.9], [130.8, 164.8, 196.0]]
    roots = [98.0, 73.4, 82.4, 65.4]
    music = np.zeros(N); drums = np.zeros(N)
    nbeats = int(total / beat) + 1
    for b in range(nbeats):
        tb = b * beat; bar = (b // 4) % 4; ch = chords[bar]
        if b % 4 == 0: add(music, note(ch[0] / 2, beat * 4, 'pad') + note(ch[1] / 2, beat * 4, 'pad') * .8 + note(ch[2] / 2, beat * 4, 'pad') * .7, tb, .045 if tb < drop else .05)
        if tb < drop:
            add(drums, tick(), tb, .16); continue
        add(drums, kick(), tb, .55)
        if b % 2 == 1: add(drums, noise_hit(.2, .07), tb, .16)
        add(drums, noise_hit(.06, .012), tb + beat / 2, .07)
        for k in range(2):  # 8th-note bass and arp
            tt = tb + k * beat / 2
            add(music, note(roots[bar], beat / 2 + .1, 'bass'), tt, .22)
            add(music, note(ch[(b * 2 + k) % 3] * 2, .5, 'pluck'), tt, .09)
    fade_from = total - 1.6
    tt = np.arange(N) / SR
    master = np.clip((total - tt) / 1.6, 0, 1); master[tt < fade_from] = 1
    bed = (music + drums) * master * 0.32

    # ---- SFX ----
    sfx = np.zeros(N)
    w = whoosh()
    for s in sched[1:]:
        add(sfx, w, s['start'] - .2, .12 if s['id'] != drop_id else .2)
    add(sfx, impact(), drop, .55)
    add(sfx, ding(), next(s['start'] for s in sched if s['id'] == 'cta') + .05, .12)

    # ---- ducking: music dips under the voice ----
    a = np.abs(voice); k = int(.25 * SR)
    sm = np.convolve(a, np.ones(k) / k, mode='same'); sm = sm / (sm.max() + 1e-9)
    duck = 1 - .5 * np.clip(sm * 3, 0, 1)
    vm = np.abs(voice) > 1e-3
    r = lambda x: 20*np.log10(np.sqrt((x[vm]**2).mean())+1e-9)
    print(name, 'voice dB %.1f' % r(voice), 'music-under-voice dB %.1f' % r(bed*duck), 'music alone dB %.1f' % (20*np.log10(np.sqrt((bed[tt>drop]**2).mean()))))
    mix = voice * 1.0 + bed * duck * 1.0 + sfx
    mix = mix / (np.abs(mix).max() + 1e-9) * .9
    st = np.stack([mix, mix], axis=1).astype(np.float32)
    subprocess.run(['ffmpeg', '-y', '-v', 'error', '-f', 'f32le', '-ar', str(SR), '-ac', '2', '-i', '-', f'{name}.wav'], input=st.tobytes(), check=True)
    json.dump({'total': total, 'scenes': sched}, open(f'{name}_timeline.json', 'w'), indent=1)
    print(name, 'total', total, 's')

if __name__ == '__main__':
    build('travel', 'intro')
    build('pilot', 'income')
