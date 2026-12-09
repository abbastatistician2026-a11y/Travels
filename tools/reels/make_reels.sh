#!/bin/bash
# One command: record voices (AI4Bharat), build audio, render both reels, encode MP4s.
set -e; cd "$(dirname "$0")"
python3 tts_parler.py
python3 build_audio.py
for n in travel pilot; do
  node render.js $n full
  ffmpeg -y -v error -framerate 30 -i frames_$n/f%05d.jpg -i $n.wav -c:v libx264 -preset slow -crf 18 -pix_fmt yuv420p -profile:v high -level 4.1 -r 30 -af loudnorm=I=-14:TP=-1.5:LRA=11 -c:a aac -b:a 192k -ar 48000 -shortest -movflags +faststart UniGo-reel-$n.mp4
  ffprobe -v error -show_entries format=duration -of csv=p=0 UniGo-reel-$n.mp4
done
