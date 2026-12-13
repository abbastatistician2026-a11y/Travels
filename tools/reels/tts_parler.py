# Record every script line with AI4Bharat Indic Parler-TTS, then trim silence and save durations/marks (same outputs as tts.py)
import json, subprocess, os, re
S = os.path.dirname(os.path.abspath(__file__)); os.chdir(S)
sc = json.load(open('script.json'))
DESC = {
 # one soft, natural male voice (Prakash) for both reels
 'travel': "Prakash speaks in a soft, warm and natural conversational tone at a moderate pace, with a close-sounding, very clear recording and no background noise.",
 'pilot': "Prakash speaks in a soft, warm and natural conversational tone at a moderate pace, with a close-sounding, very clear recording and no background noise.",
}
SEEDS = [7, 11]
jobs = []
for name, v in sc.items():
    os.makedirs(name, exist_ok=True)
    for ln in v['lines']:
        for sd in SEEDS:
            jobs.append({'out': f"{S}/{name}/{ln['id']}_s{sd}.wav", 'text': ln['say'], 'desc': DESC[name], 'seed': sd, 'temp': 0.8})
json.dump(jobs, open('parler_jobs.json', 'w'), ensure_ascii=False)
import sys
if '--pick' not in sys.argv:
    subprocess.run([os.environ.get('TTS_PY', 'python3'), f'{S}/parler_gen.py', f'{S}/parler_jobs.json'], check=True)

def trimmed(src, dst):
    subprocess.run(['ffmpeg', '-y', '-v', 'error', '-i', src, '-af', 'silenceremove=start_periods=1:start_threshold=-45dB,areverse,silenceremove=start_periods=1:start_threshold=-45dB,areverse', dst], check=True)
    return float(subprocess.check_output(['ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', dst]))

# Parler sometimes cuts a line short or rambles: keep the take whose speaking rate is most natural (~10 letters/s, no long gaps inside)
for name, v in sc.items():
    for ln in v['lines']:
        n = len(re.sub(r'[\s\W]', '', ln['say']))
        best = None
        for sd in SEEDS:
            d = trimmed(f"{name}/{ln['id']}_s{sd}.wav", f"{name}/_t.wav")
            o = subprocess.run(['ffmpeg', '-v', 'info', '-i', f"{name}/_t.wav", '-af', 'silencedetect=n=-35dB:d=0.5', '-f', 'null', '-'], capture_output=True, text=True).stderr
            gaps = sum(float(x) - 0.5 for x in re.findall(r'silence_duration: ([0-9.]+)', o))
            score = abs(n / d - 10) + 3 * gaps
            print(name, ln['id'], sd, round(d, 2), round(n / d, 1))
            if best is None or score < best[0]: best = (score, sd)
        subprocess.run(['cp', f"{name}/{ln['id']}_s{best[1]}.wav", f"{name}/{ln['id']}_raw.wav"], check=True)
        print('  pick', best[1])
out = {}
for name, v in sc.items():
    out[name] = []
    for ln in v['lines']:
        raw, t = f"{name}/{ln['id']}_raw.wav", f"{name}/{ln['id']}.wav"
        subprocess.run(['ffmpeg', '-y', '-v', 'error', '-i', raw, '-af', 'silenceremove=start_periods=1:start_threshold=-45dB,areverse,silenceremove=start_periods=1:start_threshold=-45dB,areverse,highpass=f=70,acompressor=threshold=-20dB:ratio=2.5:attack=8:release=120,loudnorm=I=-18:TP=-2', '-ar', '48000', '-ac', '1', t], check=True)
        d = float(subprocess.check_output(['ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', t]))
        o = subprocess.run(['ffmpeg', '-v', 'info', '-i', t, '-af', 'silencedetect=n=-35dB:d=0.12', '-f', 'null', '-'], capture_output=True, text=True).stderr
        ends = [float(x) for x in re.findall(r'silence_end: ([0-9.]+)', o)]
        # one mark per phrase (the animations follow the phrases): snap each phrase start to the nearest pause, else estimate by letters
        ph = [len(re.sub(r'[\s\W]', '', p)) for p in re.split(r'[,.?!…]+', ln['say']) if p.strip()]
        marks, acc = [0.0], 0
        for k in ph[:-1]:
            acc += k; est = d * acc / sum(ph)
            near = [e for e in ends if abs(e - est) < 0.6 and e > marks[-1] + 0.2]
            marks.append(round(min(near, key=lambda e: abs(e - est)) if near else est, 3))
        out[name].append({'id': ln['id'], 'dur': round(d, 3), 'marks': marks})
    print(name, round(sum(x['dur'] for x in out[name]), 1), 's')
json.dump(out, open('durs.json', 'w'), indent=1)
