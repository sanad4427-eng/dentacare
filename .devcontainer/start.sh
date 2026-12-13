#!/usr/bin/env bash
# Runs every time the Codespace starts: launches the web server on port 8000.
cd "$(dirname "$0")/.."
pkill -f "artisan serve" 2>/dev/null || true
setsid nohup php artisan serve --host=0.0.0.0 --port=8000 > storage/logs/serve.log 2>&1 < /dev/null &
