#!/usr/bin/env bash
# Stop and remove a local site replica (containers + volumes; keeps the bundle).
#   Usage: local-down.sh <site> [--purge]   (--purge also deletes local/.runtime/<site>)
set -euo pipefail
cd "$(dirname "$0")/.."

SITE="${1:?Usage: local-down.sh <site> [--purge]}"
printf 'SITE=%s\n' "$SITE" > local/.env
docker compose -p "newsai-local-$SITE" -f local/docker-compose.yml --project-directory local down -v
if [[ "${2:-}" == "--purge" ]]; then
  rm -rf "local/.runtime/$SITE"
  echo "purged local/.runtime/$SITE"
fi
