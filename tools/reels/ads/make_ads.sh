#!/bin/bash
# AD_DIR=<work folder> TTS_PY=<python with torch+parler-tts> ./make_ads.sh   (SKIP_VOICE=1 keeps recorded voices)
set -e; cd "$(dirname "$0")"; : "${AD_DIR:?}"; export AD_DIR
if [ -z "$SKIP_VOICE" ]; then python3 voice_jobs.py; for i in 0 1; do "$TTS_PY" ../parler_gen.py $AD_DIR/jobs$i.json; done; "$TTS_PY" pick_takes.py 0 1; python3 build_audio.py; fi
for n in travel pilot; do rm -rf "$AD_DIR/frames_$n"
 node render.js $n full 0 4 & node render.js $n full 1 4 & node render.js $n full 2 4 & node render.js $n full 3 4 & wait
 ffmpeg -y -v error -framerate 30 -i $AD_DIR/frames_$n/%05d.jpg -i $AD_DIR/$n.wav -vf "scale=out_color_matrix=bt709:out_range=tv,format=yuv420p" -colorspace bt709 -color_primaries bt709 -color_trc bt709 -c:v libx264 -preset medium -crf 18 -profile:v high -level 4.1 -c:a aac -b:a 256k -shortest -movflags +faststart $AD_DIR/UniGo-ad-$n.mp4
done
