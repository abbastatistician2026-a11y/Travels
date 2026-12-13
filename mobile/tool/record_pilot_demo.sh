#!/bin/bash
# Records the short screen video Google Play asks for in the "Foreground service: location" declaration:
# UniGo Pilot → tap Online → the "UniGo Pilot is online" notification → tap Offline.
# Runs inside the Android emulator job of .github/workflows/pilot-demo-video.yml.
# Output: mobile/emu-out/pilot-online-demo.mp4 (+ a few still frames to check it).
set -u
cd "$(dirname "$0")/.."            # mobile/
OUT=$PWD/emu-out; mkdir -p "$OUT"
ROOT=$(cd .. && pwd)

# --- throw-away test server with one approved Pilot (review login) and one confirmed trip ---
(cd "$ROOT" && php tools/local-setup.php 8097 >/dev/null && sed -i "s#'app_url' => 'http://127.0.0.1:8097'#'app_url' => 'http://10.0.2.2:8097'#" inc/config.php)
(cd "$ROOT" && php -S 0.0.0.0:8097 > "$OUT/php-server.log" 2>&1 &)
sleep 2
REVIEW_EMAIL=review.pilot@example.com; REVIEW_CODE=$(shuf -i 100000-999999 -n 1)
php -r '
  define("NO_SESSION", 1); require "'"$ROOT"'/inc/bootstrap.php";
  migrate_db(); seed_defaults(); setting_set("schema_version", SCHEMA_VERSION);
  if ((int) val("SELECT COUNT(*) FROM routes") === 0) load_standard_fares();
  setting_set("review_email_pilot", "'"$REVIEW_EMAIL"'"); setting_set("review_code", "'"$REVIEW_CODE"'");
  $pid = insert("pilots", ["phone" => "919000011122", "name" => "Murugan K", "email" => "'"$REVIEW_EMAIL"'", "vehicle_type" => "Sedan (4 seats)",
    "vehicle_no" => "TN31AB4521", "status" => "approved", "created_at" => now()]);
  $cid = insert("customers", ["phone" => "919876500001", "name" => "Demo Passenger", "email" => "pax@example.com", "created_at" => now()]);
  insert("bookings", ["ref" => "UG-DEMO01", "token" => bin2hex(random_bytes(8)), "customer_id" => $cid, "trip_type" => "shared",
    "from_place" => "Lalpet", "to_place" => "Chennai Airport", "pickup_address" => "Bus stand, Lalpet",
    "travel_date" => date("Y-m-d", strtotime("+1 day")), "travel_time" => "05:00", "seats" => 2, "fare_mode" => "fixed",
    "fare_per_seat" => 999, "ref_fare" => 999, "pilot_fare" => 950, "total_amount" => 1998, "status" => "paid", "pilot_id" => $pid,
    "pay_choice" => "online", "paid_at" => now(), "created_at" => now(), "updated_at" => now()]);
  echo "demo data ready\n";'

adb shell settings put global window_animation_scale 1
adb shell settings put global transition_animation_scale 1
adb shell settings put global animator_duration_scale 1
adb emu geo fix 79.83 11.93
adb shell cmd location set-location-enabled true 2>/dev/null
# keep feeding GPS fixes so the location service has a position to share
( while true; do adb emu geo fix 79.8$((RANDOM % 9)) 11.93 >/dev/null 2>&1; sleep 3; done ) &
GEO=$!

PKG=com.unicorntravelandtourism.unigo.pilot
LOG=$OUT/demo-test.log; : > "$LOG"
( while true; do
    if adb shell pm list packages 2>/dev/null | tr -d '\r' | grep -qx "package:$PKG"; then
      for p in ACCESS_FINE_LOCATION ACCESS_COARSE_LOCATION POST_NOTIFICATIONS; do adb shell pm grant "$PKG" android.permission.$p 2>/dev/null; done
    fi; sleep 2; done ) &
GRANTS=$!

adb logcat -c
# the test's DEMO_ markers arrive in real time through the device log (the test tool's own output is delayed)
adb logcat -v brief flutter:I '*:S' > "$OUT/flutter-logcat.txt" 2>/dev/null &
LOGCAT=$!
flutter test integration_test/pilot_demo_test.dart --flavor pilot -d emulator-5554 \
  --dart-define=API=http://10.0.2.2:8097 --dart-define=REVIEW_EMAIL=$REVIEW_EMAIL --dart-define=REVIEW_CODE=$REVIEW_CODE > "$LOG" 2>&1 &
TPID=$!

wait_for() {   # wait_for <text in test log> <seconds>
  local s=$SECONDS
  until grep -q "$1" "$OUT/flutter-logcat.txt" "$LOG" 2>/dev/null; do
    kill -0 $TPID 2>/dev/null || { echo "test ended before '$1'"; return 1; }
    [ $((SECONDS - s)) -gt "$2" ] && { echo "timed out waiting for '$1'"; return 1; }
    sleep 0.5
  done
}

ok=1
if wait_for DEMO_START 900; then
  adb shell rm -f /sdcard/demo.mp4
  adb shell screenrecord --bit-rate 8000000 --time-limit 120 /sdcard/demo.mp4 &
  REC=$!
  # backup: still frames, in case the emulator's screen recorder fails
  ( i=0; while true; do adb exec-out screencap -p > "$OUT/frame-$(printf %04d $i).png" 2>/dev/null; i=$((i+1)); done ) &
  FRAMES=$!
  if wait_for DEMO_ONLINE 60; then
    s=$SECONDS
    until adb shell dumpsys notification --noredact 2>/dev/null | grep -q "UniGo Pilot is online"; do
      [ $((SECONDS - s)) -gt 30 ] && { echo "notification not found; notifications listed:"; adb shell dumpsys notification --noredact | grep -E "NotificationRecord|android.title|android.text" | head -20;
        echo "--- permissions ---"; adb shell dumpsys package $PKG | grep -E "POST_NOTIFICATIONS|LOCATION|FOREGROUND" | head -12;
        echo "--- services ---"; adb shell dumpsys activity services $PKG | grep -E "ServiceRecord|isForeground|foregroundId|foregroundNoti" | head -12;
        echo "--- logcat ---"; adb logcat -d | grep -iE "geolocator|GeolocatorLocationService|ForegroundService|FGS|startForeground|notification" | grep -v "NotificationService.*android" | tail -40; ok=0; break; }
      sleep 0.5
    done
    sleep 2
    adb shell cmd statusbar expand-notifications
    sleep 2; adb exec-out screencap -p > "$OUT/check-notification.png"
    sleep 4
    adb shell cmd statusbar collapse
  else ok=0; fi
  wait_for DEMO_OFFLINE 60 || ok=0
  sleep 1; adb exec-out screencap -p > "$OUT/check-offline.png"
  wait_for DEMO_END 60 || ok=0
  sleep 1
  adb shell pkill -INT screenrecord; sleep 4
  kill $FRAMES 2>/dev/null; kill $REC 2>/dev/null
  adb pull /sdcard/demo.mp4 "$OUT/pilot-online-demo.mp4" || ok=0
else
  ok=0
fi
wait $TPID 2>/dev/null
kill $GRANTS $GEO $LOGCAT 2>/dev/null
grep -E "DEMO_|✅|❌|EXCEPTION|Error" "$LOG" | head -30
[ $ok = 1 ] || { echo "--- test output (last 80 lines) ---"; grep -v '^\[ *[=]* *\]' "$LOG" | tail -80; }

# If the screen recorder did not work, build the video from the still frames.
if [ ! -s "$OUT/pilot-online-demo.mp4" ] || [ "$(stat -c %s "$OUT/pilot-online-demo.mp4")" -lt 50000 ]; then
  echo "screenrecord gave no usable video; building it from still frames"
  n=$(ls "$OUT"/frame-*.png 2>/dev/null | wc -l)
  [ "$n" -gt 5 ] && ffmpeg -y -loglevel error -framerate 2 -i "$OUT/frame-%04d.png" -vf "scale=720:-2,format=yuv420p" -c:v libx264 "$OUT/pilot-online-demo.mp4"
fi
rm -f "$OUT"/frame-*.png
ls -l "$OUT"
[ -s "$OUT/pilot-online-demo.mp4" ] && command -v ffprobe >/dev/null && ffprobe -v error -show_entries format=duration -of csv=p=0 "$OUT/pilot-online-demo.mp4"

pkill -f "php -S 0.0.0.0:8097" 2>/dev/null
kill $(jobs -p) 2>/dev/null
[ $ok = 1 ] && [ -s "$OUT/pilot-online-demo.mp4" ]
