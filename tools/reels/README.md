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
