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
REVIEW_EMAIL=review.pilot@example.com; REVIEW_CODE=$(shuf -i 100000-999999 -n 1)
php -r '
  define("NO_SESSION", 1); require "'"$ROOT"'/inc/bootstrap.php";
  migrate_db(); seed_defaults(); setting_set("schema_version", SCHEMA_VERSION);
  if ((int) val("SELECT COUNT(*) FROM routes") === 0) load_standard_fares();
  setting_set("review_email_pilot", "'"$REVIEW_EMAIL"'"); setting_set("review_code", "'"$REVIEW_CODE"'");
  // A published Pilot ride (sedan) for the passenger test: booking it, with pickup on the way allowed.
  $pid = insert("pilots", ["phone" => "919000077788", "name" => "Emu Pilot", "email" => "emu.pilot@example.com", "vehicle_type" => "Sedan (4 seats)",
    "vehicle_no" => "TN31AB7777", "status" => "approved", "created_at" => now()]);
  insert("rides", ["pilot_id" => $pid, "from_place" => "Lalpet", "to_place" => "Chennai Airport", "ride_date" => date("Y-m-d", strtotime("+3 days")),
    "ride_time" => "05:00:00", "pilot_fare" => 1000, "fare_per_seat" => customer_price_for(1000), "seats_total" => 4, "seats_left" => 4,
    "note" => "", "status" => "published", "created_at" => now(), "updated_at" => now()]);
  echo "database ready, review login set, test ride added\n";' || fail=1

echo "API check: $(curl -s "http://127.0.0.1:8097/api/app.php?a=config" | head -c 300)"
adb shell settings put global window_animation_scale 0
adb shell settings put global transition_animation_scale 0
adb shell settings put global animator_duration_scale 0
adb emu geo fix 79.83 11.93

# screenshots every 4 s while tests run
( i=0; while true; do adb exec-out screencap -p > "$OUT/shot-$(printf %03d $i).png" 2>/dev/null; i=$((i+1)); sleep 4; done ) &
SHOTS=$!

# Runs one integration test with a time limit; on failure prints the app's own log lines.
# Location/notification permission is granted as soon as the test app is installed (the system
# "Allow?" pop-up cannot be tapped by the test). If the test tool does not exit after the result
# is printed, it is stopped after 60 s and the printed result is used.
run_test() {
  name=$1; pkg=$2; shift 2
  log="$OUT/$name-test.log"; : > "$log"
  adb logcat -c
  ( while true; do
      if adb shell pm list packages 2>/dev/null | tr -d '\r' | grep -qx "package:$pkg"; then
        for p in ACCESS_FINE_LOCATION ACCESS_COARSE_LOCATION POST_NOTIFICATIONS; do adb shell pm grant "$pkg" android.permission.$p 2>/dev/null; done
      fi; sleep 2; done ) &
  grants=$!
  flutter test "$@" -d emulator-5554 --dart-define=API=http://10.0.2.2:8097 > "$log" 2>&1 &
  tpid=$!
  tail -f "$log" --pid=$tpid | grep --line-buffered -v '^\[ *[=]* *\]' &
  start=$SECONDS; done_at=0; rc=0
  while kill -0 $tpid 2>/dev/null; do
    if [ $done_at = 0 ] && grep -qE '(Passing|Failing) tests|tests? (passed|failed)' "$log"; then done_at=$SECONDS; fi
    if [ $done_at != 0 ] && [ $((SECONDS - done_at)) -gt 60 ]; then echo "(test tool did not exit after the result; stopping it)"; pkill -P $tpid; kill $tpid 2>/dev/null; break; fi
    if [ $((SECONDS - start)) -gt 900 ]; then echo "$name test did not finish within 15 minutes"; pkill -P $tpid; kill $tpid 2>/dev/null; rc=124; break; fi
    sleep 5
  done
  wait $tpid 2>/dev/null; [ $rc = 124 ] || rc=$?
  kill $grants 2>/dev/null; sleep 2
  if grep -q '❌' "$log" || ! grep -q '✅' "$log"; then rc=1; else rc=0; fi
  if [ $rc != 0 ]; then
    echo "--- $name: last app log lines ---"
    adb logcat -d | grep -E "flutter|AndroidRuntime|FATAL|ANR" | tail -80
    fail=1
  else
    echo "$name test PASSED"
  fi
}

echo "=== Passenger app test ==="
run_test passenger com.unicorntravelandtourism.unigo integration_test/passenger_test.dart --flavor passenger

echo "=== Pilot app test ==="
run_test pilot com.unicorntravelandtourism.unigo.pilot integration_test/pilot_test.dart --flavor pilot --dart-define=REVIEW_EMAIL=$REVIEW_EMAIL --dart-define=REVIEW_CODE=$REVIEW_CODE

echo "=== Release builds: start each app and check it does not crash ==="
for app in passenger:com.unicorntravelandtourism.unigo pilot:com.unicorntravelandtourism.unigo.pilot; do
  f=${app%%:*}; pkg=${app#*:}
  apk=build/app/outputs/flutter-apk/app-$f-release.apk
  [ -f "$apk" ] || { echo "missing $apk"; fail=1; continue; }
  adb uninstall "$pkg" >/dev/null 2>&1
  adb install -r "$apk" >/dev/null && adb logcat -c && adb logcat -b crash -c
  adb shell am start -W -n "$pkg/com.unicorntravelandtourism.unigo.MainActivity" >/dev/null 2>&1
  sleep 15
  adb exec-out screencap -p > "$OUT/release-$f.png"
  adb logcat -d > "$OUT/release-$f-logcat.txt"
  crash=$(adb logcat -d -b crash)
  if [ -n "$crash" ] || ! adb shell pidof "$pkg" >/dev/null; then
    echo "CRASH in $f release:"; echo "$crash" | head -40
    grep -E " (E|F) " "$OUT/release-$f-logcat.txt" | grep -iE "flutter|$pkg|AndroidRuntime|DEBUG" | head -40
    fail=1
  else
    echo "$f release started OK"; grep -E "I flutter|E flutter" "$OUT/release-$f-logcat.txt" | head -10
  fi
done

kill $SHOTS 2>/dev/null
# stop everything this script started, so the CI step can end
pkill -f "php -S 0.0.0.0:8097" 2>/dev/null
kill $(jobs -p) 2>/dev/null
exit $fail
