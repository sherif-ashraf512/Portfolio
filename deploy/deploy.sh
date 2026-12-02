#!/usr/bin/env bash
# Builds and (re)deploys the site from the files already in $APP_DIR. Run it again for every update.
#   sudo bash /var/www/Portfolio/deploy/deploy.sh --first    # very first time: also creates the owner account + starting data
#   sudo bash /var/www/Portfolio/deploy/deploy.sh            # every later update
# Options: --skip-front (backend only)   --skip-back (frontend only)
set -euo pipefail
. "$(dirname "$0")/lib.sh"
need_root

FIRST=0; SKIP_FRONT=0; SKIP_BACK=0
for a in "$@"; do case "$a" in --first) FIRST=1;; --skip-front) SKIP_FRONT=1;; --skip-back) SKIP_BACK=1;; *) echo "unknown option $a"; exit 2;; esac; done

BACK="$APP_DIR/back"; FRONT="$APP_DIR/front"
envval() { grep -E "^$1=" "$BACK/.env" | tail -1 | cut -d= -f2- | tr -d '"' || true; }

if [ "$SKIP_BACK" -eq 0 ]; then
  title "Backend"
  [ -f "$BACK/.env" ] || { echo "${R}$BACK/.env is missing: copy deploy/env/back.env.production.example to it and fill it in.${N}"; exit 1; }
  [ "$(envval APP_ENV)" = "production" ] || { echo "${R}APP_ENV must be 'production' in $BACK/.env${N}"; exit 1; }
  [ "$(envval APP_DEBUG)" = "false" ]    || { echo "${R}APP_DEBUG must be 'false' in $BACK/.env (it would leak errors to visitors)${N}"; exit 1; }
  [ "$(envval DB_CONNECTION)" = "mysql" ] || { echo "${R}DB_CONNECTION must be 'mysql' in $BACK/.env${N}"; exit 1; }
  [ -n "$(envval DB_PASSWORD)" ] || { echo "${R}DB_PASSWORD is empty in $BACK/.env (see /root/.${DB_NAME}-db.txt)${N}"; exit 1; }

  cd "$BACK"
  export COMPOSER_ALLOW_SUPERUSER=1
  composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
  grep -qE '^APP_KEY=base64:' .env || php artisan key:generate --force
  php artisan migrate --force
  if [ "$FIRST" -eq 1 ]; then
    php artisan db:seed --force      # owner account (password printed once if ADMIN_PASSWORD is empty), kinds, projects
  fi
  php artisan optimize             # caches config, routes, events, views
  # the web user must be able to write logs, cache and uploaded images; nobody else needs to
  mkdir -p storage/app/public/projects storage/logs storage/framework/{cache,sessions,views} bootstrap/cache
  chown -R "$WEB_USER":"$WEB_USER" storage bootstrap/cache
  chmod -R ug+rwX storage bootstrap/cache
  chmod 640 .env; chown root:"$WEB_USER" .env
  ok "backend ready"
fi

if [ "$SKIP_FRONT" -eq 0 ]; then
  title "Frontend"
  [ -f "$FRONT/.env.production" ] || { echo "${R}$FRONT/.env.production is missing: copy deploy/env/front.env.production.example to it.${N}"; exit 1; }
  grep -q '^VITE_SITE_URL=https://' "$FRONT/.env.production" || { echo "${R}VITE_SITE_URL in front/.env.production must be the https address of the site (canonical, sitemap, og:image use it).${N}"; exit 1; }
  have node || { echo "${R}node is not installed here. Build on your PC (npm run build) and upload front/dist, then run with --skip-front.${N}"; exit 1; }
  cd "$FRONT"
  npm ci --no-audit --no-fund
  npm run build           # Vite reads .env.production by itself
  [ -f dist/index.html ] || { echo "${R}build did not produce dist/index.html${N}"; exit 1; }
  chmod -R a+rX dist
  ok "frontend built: $(du -sh dist | cut -f1)"
fi

title "Reload"
sock="$(php_fpm_sockets | head -1 || true)"
if [ -n "$sock" ]; then svc="$(basename "$sock" .sock)"; systemctl reload "$svc" && ok "reloaded $svc (fresh opcache)"; fi
if have supervisorctl && supervisorctl status 2>/dev/null | grep -q "$SUPERVISOR_PROGRAM"; then
  (cd "$BACK" && php artisan queue:restart) && ok "queue worker told to restart after its current job"
fi
if have nginx && nginx -t >/dev/null 2>&1; then systemctl reload nginx && ok "nginx reloaded"; else echo "${Y}nginx config not valid or nginx missing: not reloaded${N}"; fi

echo
echo "${G}${B}Deployed.${N} Check: curl -sI https://$DOMAIN | head -5 ; curl -s https://$DOMAIN/api/v1/projects | head -c 300"
