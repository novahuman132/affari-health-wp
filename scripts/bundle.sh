#!/usr/bin/env bash
# Package a shareable site bundle (DB dump + themes/plugins/uploads + meta) for
# local development. Requires server SSH. Colleagues consume it with local-up.sh
# and need NO server access.   Usage: bundle.sh <site>
source "$(dirname "$0")/_lib.sh"

DATE=$(date +%F)
OUT="sites/$SITE/bundles"
mkdir -p "$OUT"

echo "== exporting DB + packing wp-content (themes/plugins/uploads) on the server =="
"${WPSSH[@]}" "
  set -e
  cd $WP_APP_PATH && wp db export ~/bundle-db.sql >/dev/null
  printf 'SITE_URL=%s\n' \"\$(cd $WP_APP_PATH && wp option get siteurl)\" > ~/bundle-meta.env
  tar czf ~/bundle.tar.gz -C $WP_APP_PATH/wp-content themes plugins uploads -C ~ bundle-db.sql bundle-meta.env
  rm -f ~/bundle-db.sql ~/bundle-meta.env
  du -sh ~/bundle.tar.gz
"
echo "== downloading =="
scp -i "$WP_SSH_KEY" "$WP_SSH_USER@$WP_SSH_HOST:~/bundle.tar.gz" "$OUT/$SITE-$DATE.tar.gz"
"${WPSSH[@]}" "rm -f ~/bundle.tar.gz"
echo "bundle ready (NOT committed — share via Drive etc.): $OUT/$SITE-$DATE.tar.gz"
