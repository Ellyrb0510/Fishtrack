#!/usr/bin/env bash

set -Eeuo pipefail

mkdir -p "$FISHTRACK_PRIVATE_STORAGE" "$(dirname "$FISHTRACK_MODEL_PATH")"

php artisan migrate --force --no-interaction
php artisan fishtrack:seed-catalog --no-interaction

/opt/fishtrack-python/bin/uvicorn main:app --app-dir python_service --host 127.0.0.1 --port 8100 &
python_pid=$!

php artisan queue:work database --queue=video-processing,default --sleep=1 --tries=1 --timeout=82800 --no-interaction &
queue_pid=$!

php artisan schedule:work --no-interaction &
scheduler_pid=$!

php artisan serve --host=0.0.0.0 --port="${PORT:-8080}" --no-reload &
web_pid=$!

child_pids=("$python_pid" "$queue_pid" "$scheduler_pid" "$web_pid")

stop_children() {
    kill "${child_pids[@]}" 2>/dev/null || true
    wait "${child_pids[@]}" 2>/dev/null || true
}

trap stop_children EXIT INT TERM

set +e
wait "$web_pid"
exit_code=$?
set -e

exit "$exit_code"
