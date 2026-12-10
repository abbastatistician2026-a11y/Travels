#!/bin/bash
# Runs inside the Android emulator job (GitHub Actions). Starts a throw-away UniGo test server (SQLite,
# test mode), then drives both apps on the emulator and saves screenshots to mobile/emu-out/.
set -u
cd "$(dirname "$0")/.."            # mobile/
OUT=$PWD/emu-out; mkdir -p "$OUT"
ROOT=$(cd .. && pwd)
fail=0

# --- test server ---
(cd "$ROOT" && php tools/local-setup.php 8097 >/dev/null && sed -i "s#'app_url' => 'http://127.0.0.1:8097'#'app_url' => 'http://10.0.2.2:8097'#" inc/config.php)
(cd "$ROOT" && php -S 0.0.0.0:8097 > "$OUT/php-server.log" 2>&1 &)
sleep 2
curl -s "http://127.0.0.1:8097/api/app.php?a=config" | head -c 200; echo
REVIEW_EMAIL=review.pilot@example.com; REVIEW_CODE=$(shuf -i 100000-999999 -n 1)
php -r '
  define("NO_SESSION", 1); require "'"$ROOT"'/inc/bootstrap.php";
  setting_set("review_email_pilot", "'"$REVIEW_EMAIL"'"); setting_set("review_code", "'"$REVIEW_CODE"'");
  echo "review login set\n";'

adb shell settings put global window_animation_scale 0
adb shell settings put global transition_animation_scale 0
adb shell settings put global animator_duration_scale 0
adb emu geo fix 79.83 11.93

# screenshots every 4 s while tests run
( i=0; while true; do adb exec-out screencap -p > "$OUT/shot-$(printf %03d $i).png" 2>/dev/null; i=$((i+1)); sleep 4; done ) &
SHOTS=$!
# grant location/notification permission to the Pilot app as soon as it is installed
( for _ in $(seq 1 300); do
    if adb shell pm list packages | grep -q 'unigo.pilot'; then
      for p in ACCESS_FINE_LOCATION ACCESS_COARSE_LOCATION POST_NOTIFICATIONS; do adb shell pm grant com.unicorntravelandtourism.unigo.pilot android.permission.$p 2>/dev/null; done
      break
    fi; sleep 1; done ) &

echo "=== Passenger app test ==="
flutter test integration_test/passenger_test.dart --flavor passenger -d emulator-5554 \
  --dart-define=API=http://10.0.2.2:8097 2>&1 | tee "$OUT/passenger-test.log" | tail -25
[ "${PIPESTATUS[0]}" = 0 ] || fail=1

echo "=== Pilot app test ==="
flutter test integration_test/pilot_test.dart --flavor pilot -d emulator-5554 \
  --dart-define=API=http://10.0.2.2:8097 --dart-define=REVIEW_EMAIL=$REVIEW_EMAIL --dart-define=REVIEW_CODE=$REVIEW_CODE 2>&1 | tee "$OUT/pilot-test.log" | tail -25
[ "${PIPESTATUS[0]}" = 0 ] || fail=1

echo "=== Release builds: start each app and check it does not crash ==="
for app in passenger:com.unicorntravelandtourism.unigo pilot:com.unicorntravelandtourism.unigo.pilot; do
  f=${app%%:*}; pkg=${app#*:}
  apk=build/app/outputs/flutter-apk/app-$f-release.apk
  [ -f "$apk" ] || { echo "missing $apk"; fail=1; continue; }
  adb uninstall "$pkg" >/dev/null 2>&1
  adb install -r "$apk" >/dev/null && adb logcat -c
  adb shell monkey -p "$pkg" -c android.intent.category.LAUNCHER 1 >/dev/null 2>&1
  sleep 12
  adb exec-out screencap -p > "$OUT/release-$f.png"
  if adb logcat -d | grep -E "FATAL EXCEPTION|AndroidRuntime: " > "$OUT/release-$f-crash.txt"; then echo "CRASH in $f release"; fail=1; else echo "$f release started OK"; fi
done

kill $SHOTS 2>/dev/null
exit $fail
