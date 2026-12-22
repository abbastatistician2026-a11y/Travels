# UniGo Instagram reels (tools)

Makes the two 1080×1920 reels in `docs/reels/` (travellers, Pilots) with a Tamil voice.

- `script.json`: the spoken lines (casual Tamil Nadu slang). Edit here to change the words.
- `reel.html`: all scenes and animations (navy/gold UniGo theme).
- `make_reels.sh`: records the voice with AI4Bharat Indic Parler-TTS, builds music and mix, renders and encodes.

Needs: ffmpeg, Node + Playwright (Chromium), Noto Sans Tamil font, Python with numpy,
and a Python environment with `torch` and `parler-tts==0.2.3` (set `TTS_PY` to its python).
The AI4Bharat model is gated: a Hugging Face read token with the model's terms accepted.
`tts.py` is the older Microsoft-voice version (no account needed).

## Cartoon ads (`ads/`)
`AD_DIR=<work folder> TTS_PY=<python with torch, parler-tts> ads/make_ads.sh` makes `UniGo-ad-travel.mp4` and `UniGo-ad-pilot.mp4`.
Edit the words in `ads/script.json`. Font: Baloo Thambi 2 (SIL Open Font License).

## Realistic ads (`real/`)
Photo-style ads (men only), `docs/reels/UniGo-real-*.mp4`. Words: `script.json`. Chosen photos and voice takes: `docs/reels/real-src/`.
1. Copy `real-src/img` and `real-src/raw` to a work folder; convert the photos to PNG. New photos: `photos.py jobs.json` (FLUX.2 klein 4B).
2. `AD_DIR=<work> python real/build.py depth`, then `build.py audio` (voice, soft music, about -11 LUFS).
3. `AD_DIR=<work> node real/render.js travel|pilot preview` (check frames) or `full 0 1`, then join frames + wav with ffmpeg (30 fps).
