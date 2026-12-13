#!/usr/bin/env bash
# Runs each time the editor connects: keeps the web server on port 8000 running in this terminal.
cd "$(dirname "$0")/.."
pkill -f "artisan serve" 2>/dev/null || true
exec php artisan serve --host=0.0.0.0 --port=8000
