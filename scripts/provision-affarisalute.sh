#!/usr/bin/env bash
# One-time setup of Affari e Salute — Healthspan (own areas/rubriche, own theme).
# Idempotent.   Usage: provision-affarisalute.sh
# Prereqs: sites/affarisalute/site.env and a fresh WordPress app.
# Optional: BRAND_DIR with logo.png (horizontal logo, transparent, positive) and
# icon-512.png — without it the theme uses the logo files it ships with.
# LOCAL=1 (set by local-fresh.sh): run the WordPress steps against the local
# Docker replica instead — server-only steps (mu-plugin deploy, theme upload,
# plugins, brand images, cron, cache purge) are skipped.
if [[ "${LOCAL:-}" == 1 ]]; then
  set -euo pipefail
  cd "$(dirname "$0")/.."
  WPSSH=(docker compose -p newsai-local-affarisalute -f local/docker-compose.yml --project-directory local exec -T -u www-data wordpress bash -c)
  WP_APP_PATH=/var/www/html
else
  source "$(dirname "$0")/_lib.sh" affarisalute
fi
WP="cd $WP_APP_PATH && wp"
server() { [[ "${LOCAL:-}" != 1 ]]; }
# PHP sent inline (base64 + eval), never staged as a .php file in the server's home:
# deploy.sh installs every ~/*.php it finds there as an mu-plugin.
run_php() { "${WPSSH[@]}" "$WP eval \"\$(printf %s '$(base64 < "$1" | tr -d '\n')' | base64 -d | sed '1d')\""; }

if server; then
echo "== 1. mu-plugins =="
"$(dirname "$0")/deploy.sh" affarisalute
fi

echo "== 2. theme (affarisalute) =="
# locally the theme is bind-mounted from the repo (local/docker-compose.yml)
server && tar -C themes -cf - affarisalute | "${WPSSH[@]}" "mkdir -p $WP_APP_PATH/wp-content/themes && tar -C $WP_APP_PATH/wp-content/themes -xf -"
"${WPSSH[@]}" "$WP theme activate affarisalute"

if server; then
echo "== 3. cache plugin + login protection =="
"${WPSSH[@]}" "$WP plugin activate breeze 2>/dev/null; $WP plugin install limit-login-attempts-reloaded --activate 2>&1 | tail -1"
fi

echo "== 4. identity, language, options (Italian only) =="
"${WPSSH[@]}" "$WP language core install it_IT --activate 2>&1 | tail -1
  $WP option update blogname 'Affari e Salute' && $WP option update blogdescription 'Vivere a lungo, in salute e con i conti in ordine' \
  && $WP option update timezone_string Europe/Rome && $WP option update date_format 'j F Y' && $WP option update time_format 'H:i' \
  && $WP option update newsai_site_key affarisalute && $WP option update show_on_front posts \
  && $WP option update as_publisher_legal_name 'Global Affairs Network LLC' \
  && $WP option update permalink_structure '/%year%/%monthnum%/%postname%/' && $WP rewrite flush \
  && $WP option update blog_public 0"

echo "== 5. pages (before menus: the menu links to them) =="
run_php "$(dirname "$0")/create-pages-affarisalute.php"

echo "== 6. areas, rubriche, formats, clinical areas, menus (names ARE the NewsAI contract) =="
run_php "$(dirname "$0")/setup-terms-affarisalute.php"
"${WPSSH[@]}" "$WP rewrite flush"

echo "== 7. brand images (optional) =="
if server && [[ -n "${BRAND_DIR:-}" ]]; then
  for F in icon-512.png logo.png; do scp -i "$WP_SSH_KEY" "$BRAND_DIR/$F" "$WP_SSH_USER@$WP_SSH_HOST:~/as-$F"; done
  "${WPSSH[@]}" "set -e; cd $WP_APP_PATH
    if [ \"\$(wp eval 'echo (int) get_theme_mod(\"custom_logo\");')\" = 0 ]; then
      LID=\$(wp media import ~/as-logo.png --title='Affari e Salute' --alt='Affari e Salute — Healthspan' --porcelain); wp theme mod set custom_logo \$LID
      IID=\$(wp media import ~/as-icon-512.png --title='Affari e Salute icon' --alt='Affari e Salute' --porcelain); wp option update site_icon \$IID
      echo '   logo + icon set'
    else echo '   logo already set'; fi
    rm -f ~/as-icon-512.png ~/as-logo.png"
else
  echo "   BRAND_DIR not set — theme uses the logo files it ships with"
fi

if ! server; then
  echo "Done (local replica). Server-only steps 1, 3, 7, 8 skipped."
  exit 0
fi

echo "== 8. cron (system cron runs WP-Cron; built-in pseudo-cron off) =="
"${WPSSH[@]}" "$WP config set DISABLE_WP_CRON true --raw --type=constant && $WP config get DISABLE_WP_CRON
  LINE='* * * * * cd $WP_APP_PATH && /usr/local/bin/wp cron event run --due-now >/dev/null 2>&1'
  (crontab -l 2>/dev/null | grep -qF \"\$LINE\") && echo '   cron line exists' || { (crontab -l 2>/dev/null; echo \"\$LINE\") | crontab - && echo '   cron line added'; }"

"${WPSSH[@]}" "$WP eval \"do_action('breeze_clear_all_cache');\" 2>/dev/null || true"
echo "Done. Staging stays noindexed (blog_public=0). Next: create the mediaforce-news-desk"
echo "account + app password (NOT Administrator), the persona authors and the two real"
echo "people (Angela Maurizi, Marco Bernardini: newsai_verified_person=1), then register"
echo "the site in NewsAI. See docs/handoff-affarisalute.md."
