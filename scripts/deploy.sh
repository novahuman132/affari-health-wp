#!/usr/bin/env bash
# Deploy mu-plugins/ to a site and purge its caches.   Usage: deploy.sh <site>
source "$(dirname "$0")/_lib.sh"

# SFTP can't follow Cloudways' "applications" symlink — stage via ~ then cp.
for f in mu-plugins/*.php; do
  scp -i "$WP_SSH_KEY" "$f" "$WP_SSH_USER@$WP_SSH_HOST:~/"
done
"${WPSSH[@]}" "
  set -e
  mkdir -p $WP_APP_PATH/wp-content/mu-plugins
  cd $WP_APP_PATH/wp-content/mu-plugins
  for f in ~/[!.]*.php; do php -l \"\$f\" >/dev/null; done   # lint before install
  cp ~/[!.]*.php . && chmod 664 *.php && rm -f ~/[!.]*.php
  cd $WP_APP_PATH && wp eval \"do_action('breeze_clear_all_cache');\" 2>/dev/null || true
  echo 'deployed + cache purged:' && ls -la wp-content/mu-plugins/*.php
"
