# Record every script line with AI4Bharat Indic Parler-TTS, then trim silence and save durations/marks (same outputs as tts.py)
import json, subprocess, os, re
S = os.path.dirname(os.path.abspath(__file__)); os.chdir(S)
sc = json.load(open('script.json'))
DESC = {
 'travel': "Jaya speaks in a lively, cheerful and excited tone at a fast pace, like a Tamil radio advertisement, with very clear audio and no background noise.",
 'pilot': "A friendly young male speaker speaks in an energetic, warm and expressive tone at a moderately fast pace, like a Tamil radio advertisement, with very clear audio and no background noise.",
}
jobs = []
for name, v in sc.items():
    os.makedirs(name, exist_ok=True)
    for ln in v['lines']:
        jobs.append({'out': f"{S}/{name}/{ln['id']}_raw.wav", 'text': ln['say'], 'desc': DESC[name], 'seed': 7})
json.dump(jobs, open('parler_jobs.json', 'w'), ensure_ascii=False)
subprocess.run([os.environ.get('TTS_PY', 'python3'), f'{S}/parler_gen.py', f'{S}/parler_jobs.json'], check=True)
out = {}
for name, v in sc.items():
    out[name] = []
    for ln in v['lines']:
        raw, t = f"{name}/{ln['id']}_raw.wav", f"{name}/{ln['id']}.wav"
        subprocess.run(['ffmpeg', '-y', '-v', 'error', '-i', raw, '-af', 'silenceremove=start_periods=1:start_threshold=-45dB,areverse,silenceremove=start_periods=1:start_threshold=-45dB,areverse,loudnorm=I=-18:TP=-2', '-ar', '48000', '-ac', '1', t], check=True)
        d = float(subprocess.check_output(['ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', t]))
        o = subprocess.run(['ffmpeg', '-v', 'info', '-i', t, '-af', 'silencedetect=n=-35dB:d=0.12', '-f', 'null', '-'], capture_output=True, text=True).stderr
        out[name].append({'id': ln['id'], 'dur': round(d, 3), 'marks': [0.0] + [round(float(x), 3) for x in re.findall(r'silence_end: ([0-9.]+)', o)]})
    print(name, round(sum(x['dur'] for x in out[name]), 1), 's')
json.dump(out, open('durs.json', 'w'), indent=1)
