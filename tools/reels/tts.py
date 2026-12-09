import json, subprocess, os, sys
sc = json.load(open('script.json')); px = os.environ['HTTPS_PROXY']; out = {}
for name, v in sc.items():
    os.makedirs(name, exist_ok=True); tot = 0; out[name] = []
    for ln in v['lines']:
        f = f"{name}/{ln['id']}.mp3"
        if not os.path.exists(f) or os.path.getsize(f) == 0:
            subprocess.run(['edge-tts', '--proxy', px, '--voice', v['voice'], f"--rate={v['rate']}", '--text', ln['say'], '--write-media', f], check=True, capture_output=True)
        t = f"{name}/{ln['id']}.wav"
        subprocess.run(['ffmpeg','-y','-v','error','-i',f,'-af','silenceremove=start_periods=1:start_threshold=-45dB,areverse,silenceremove=start_periods=1:start_threshold=-45dB,areverse','-ar','48000','-ac','1',t],check=True)
        f = t
        d = float(subprocess.check_output(['ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', f]))
        out[name].append({'id': ln['id'], 'dur': round(d, 3)}); tot += d
    print(name, round(tot, 1), 's', [(x['id'], x['dur']) for x in out[name]])
json.dump(out, open('durs.json', 'w'), indent=1)
