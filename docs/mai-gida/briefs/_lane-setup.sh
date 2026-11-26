#!/usr/bin/env bash
# Create one isolated lane: worktree on branch mg/<lane> off the CURRENT build tip, private Postgres DBs, .env, vendor.
# usage: docs/mai-gida/briefs/_lane-setup.sh m1a
set -euo pipefail
LANE="${1:?lane name, e.g. m1a}"
ROOT="$(cd "$(dirname "$0")/../../.." && pwd)"
WT="$ROOT/.worktrees/$LANE"
[ -d "$WT" ] || git -C "$ROOT" worktree add "$WT" -b "mg/$LANE" build
DB="wk_lane_${LANE}"; TDB="wk_lane_${LANE}_test"
for d in "$DB" "$TDB"; do psql -U postgres -h 127.0.0.1 -lqt | cut -d'|' -f1 | grep -qw "$d" || createdb -U postgres -h 127.0.0.1 "$d"; done
cd "$WT/mai-gida"
[ -f .env ] || sed -e "s/^DB_DATABASE=.*/DB_DATABASE=$DB/" "$ROOT/mai-gida/.env" > .env
[ -d vendor ] || composer install --no-interaction --prefer-dist -q
[ -d node_modules ] || (npm ci --silent 2>/dev/null || true)
echo "lane $LANE ready: $WT  (DB_DATABASE=$DB, tests: DB_DATABASE=$TDB)"
