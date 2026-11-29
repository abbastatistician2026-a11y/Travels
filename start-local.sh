#!/bin/sh
# UniGo - test on your Mac / Linux laptop:  sh start-local.sh
cd "$(dirname "$0")" || exit 1
if ! command -v php >/dev/null 2>&1; then
  echo "PHP was not found. Mac: install Homebrew (https://brew.sh) then run: brew install php"
  exit 1
fi
php tools/local-setup.php 8080 || exit 1
( sleep 1; command -v open >/dev/null && open http://127.0.0.1:8080/ || xdg-open http://127.0.0.1:8080/ ) >/dev/null 2>&1 &
php -S 127.0.0.1:8081 -t utt >/dev/null 2>&1 &
UTT_PID=$!
trap "kill $UTT_PID 2>/dev/null" EXIT INT TERM
php -S 127.0.0.1:8080
