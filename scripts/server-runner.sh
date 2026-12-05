#!/usr/bin/env bash
# Local development only. The parent runner supervises this foreground process.
set -euo pipefail
ROOT="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
HOST="${ESPORTS_HOST:-127.0.0.1}"
PORT="${ESPORTS_PORT:-8081}"
fail() { printf 'Esports: %s\n' "$*" >&2; exit 1; }
case "${1:-}" in
  -h|--help) echo 'Usage: server-runner.sh [dev] (ESPORTS_HOST, ESPORTS_PORT)'; exit 0 ;;
  ''|dev) ;;
  *) fail 'Expected dev mode' ;;
esac
[[ "$HOST" == 127.0.0.1 || "$HOST" == localhost ]] || fail 'Local development requires a loopback host'
[[ "$PORT" =~ ^[0-9]{1,5}$ ]] && (( 10#$PORT >= 1 && 10#$PORT <= 65535 )) || fail 'Invalid port'
command -v php >/dev/null || fail 'PHP CLI is required'
php -r 'exit(PHP_VERSION_ID >= 80100 ? 0 : 1);' || fail 'PHP 8.1 or newer is required'
php -r 'exit(extension_loaded("pdo_mysql") ? 0 : 1);' || fail 'PHP pdo_mysql is required'
cd "$ROOT"
[[ -f index.php && -f config.php && -f scripts/server-router.php && -f composer.json ]] || fail 'Incomplete esports checkout'
if [[ ! -f vendor/autoload.php ]]; then
  command -v composer >/dev/null || fail 'Composer is required to install dependencies'
  composer install --no-interaction --prefer-dist
fi
if [[ ! -f .env && ! -f env && ( -z "${DB_NAME:-}" || -z "${DB_USER:-}" ) ]]; then
  fail 'Configure a local MySQL database using .env or DB_NAME/DB_USER environment variables'
fi
export APP_URL="http://$HOST:$PORT"
export APP_ENV="${ESPORTS_APP_ENV:-development}"
printf 'Esports development: %s/\nUse a development database; no migrations are run automatically.\n' "$APP_URL"
exec php -S "$HOST:$PORT" -t "$ROOT" "$ROOT/scripts/server-router.php"
