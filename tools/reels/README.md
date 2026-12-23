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
Photo-style ads (men only), `docs/reels/UniGo-real-*.mp4`. Two men talking; words in `script.json`, written the way Tamil is spoken. Final photos and voice takes: `docs/reels/real-src/`.
1. Copy `real-src/img` (as PNG) and `real-src/raw` to a work folder.
2. Voices: from the work folder with `script.json` beside it, `python voices.py` (edge-tts; friend = Brian, Ahmad = William, Murugan and end card = Valluvar).
3. New photos (Z-Image-Turbo, about 6 min each on CPU): `photo_text.py photos.json`, then `photo_make.py photos.json`. `./dl/z` = Z-Image config/VAE, `./dl/zc` = ComfyUI single-file weights, `./dl/klein` = FLUX.2 klein text encoder (same Qwen3-4B). Check every hand, face and seat; `touch.py in out` blurs plates and signs.
4. `AD_DIR=<work> python real/build.py photos`, then `build.py audio` (about -9 LUFS, tuned for phone speakers).
5. `AD_DIR=<work> node real/render.js travel|pilot preview` (check frames) or `full 0 1`, then join frames + wav with ffmpeg (30 fps).

Second pair (airport, stand): same steps with `script2.json`, `photos2.json`, `touch2.py`, sources in `real-src/img2` (already retouched, skip touch2) and `raw2`. Set `SCRIPT=script2.json` for build.py and `PAGE=ad2.html` for render.js (`airport|stand`). Voices: father = Dad, Ahmad = Bri, Selvam = Wil, end card = Val. Prompts that say "someone outside the picture" tend to add a stranger; say "alone, only one person" instead. Check cars keep left.
