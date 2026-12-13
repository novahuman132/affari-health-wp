#!/usr/bin/env bash
# Shared: resolve the target site from the first argument and load its env.
set -euo pipefail
cd "$(dirname "$0")/.."

SITE="${1:-}"
if [[ -z "$SITE" || ! -d "sites/$SITE" ]]; then
  echo "Usage: $(basename "$0") <site>    (available: $(ls sites | tr '\n' ' '))" >&2
  exit 1
fi
if [[ ! -f "sites/$SITE/site.env" ]]; then
  echo "sites/$SITE/site.env missing — copy site.env.example and fill it in" >&2
  exit 1
fi
source "sites/$SITE/site.env"
WPSSH=(ssh -i "$WP_SSH_KEY" "$WP_SSH_USER@$WP_SSH_HOST")
