#!/usr/bin/env bash
# Installs the nginx site and the supervisor worker. Safe by design:
#   - never overwrites an existing file
#   - `nginx -t` must pass, otherwise the new site is removed again and nginx is NOT reloaded
#   - refuses to continue if the domain or the supervisor program already exists
#
#   sudo bash install-configs.sh nginx-http     # step A: port 80 only, before the certificate exists
#   sudo bash install-configs.sh nginx-ssl      # step B: the real site (needs the certificate files)
#   sudo bash install-configs.sh supervisor     # the queue worker
# Optional: CERT=/path/fullchain.pem KEY=/path/privkey.pem PHP_FPM_SOCK=/run/php/php8.3-fpm.sock
set -euo pipefail
. "$(dirname "$0")/lib.sh"
need_root

what="${1:-}"
SITE_AVAIL="/etc/nginx/sites-available/$NGINX_SITE"
SITE_ENABLED="/etc/nginx/sites-enabled/$NGINX_SITE"
SNIPPET="/etc/nginx/snippets/sherifashraf-security.conf"

pick_php_sock() {
  if [ -n "${PHP_FPM_SOCK:-}" ]; then echo "$PHP_FPM_SOCK"; return; fi
  local v; v="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
  if [ -S "/run/php/php${v}-fpm.sock" ]; then echo "/run/php/php${v}-fpm.sock"; return; fi
  local all; all="$(php_fpm_sockets)"
  echo "${R}No php${v}-fpm.sock. Sockets found: ${all:-none}. Re-run with PHP_FPM_SOCK=/run/php/phpX.Y-fpm.sock${N}" >&2
  exit 1
}

install_nginx() {
  local mode="$1" src tmp
  have nginx || { echo "${R}nginx not installed${N}"; exit 1; }
  local backup=""
  if [ -e "$SITE_AVAIL" ]; then
    # the only file we may replace is our own step-A placeholder; anything else is somebody's config
    if [ "$mode" = ssl ] && grep -q "STEP A: used ONLY until the certificate exists" "$SITE_AVAIL"; then
      backup="$(mktemp)"; cp "$SITE_AVAIL" "$backup"; rm -f "$SITE_ENABLED" "$SITE_AVAIL"
    else
      echo "${R}$SITE_AVAIL already exists: not overwriting. Remove or rename it first.${N}"; exit 1
    fi
  elif nginx -T 2>/dev/null | grep -qE "server_name[^;]*[[:space:]]$DOMAIN([[:space:];])"; then
    echo "${R}$DOMAIN is already a server_name somewhere in the nginx config: not adding a second one.${N}"; exit 1
  fi

  mkdir -p "$ACME_ROOT" /etc/nginx/snippets
  [ -e "$SNIPPET" ] || install -m 644 "$DEPLOY_DIR/nginx/sherifashraf-security.conf" "$SNIPPET"

  tmp="$(mktemp)"
  if [ "$mode" = http ]; then
    src="$DEPLOY_DIR/nginx/$DOMAIN.http.conf"
    sed -e "s#__ACME_ROOT__#$ACME_ROOT#g" "$src" > "$tmp"
  else
    src="$DEPLOY_DIR/nginx/$DOMAIN.conf"
    local cert="${CERT:-/etc/letsencrypt/live/$DOMAIN/fullchain.pem}" key="${KEY:-/etc/letsencrypt/live/$DOMAIN/privkey.pem}" sock; sock="$(pick_php_sock)"
    [ -r "$cert" ] || { echo "${R}Certificate not found: $cert${N}  (set CERT=... KEY=... if your tool stores it elsewhere)"; exit 1; }
    [ -r "$key" ]  || { echo "${R}Key not found: $key${N}"; exit 1; }
    [ -d "$APP_DIR/front/dist" ] || echo "${Y}warning: $APP_DIR/front/dist does not exist yet (run deploy.sh), nginx will answer 404 until it does${N}"
    sed -e "s#__ACME_ROOT__#$ACME_ROOT#g" -e "s#__CERT__#$cert#g" -e "s#__KEY__#$key#g" \
        -e "s#__PHP_FPM_SOCK__#$sock#g" -e "s#__APP_DIR__#$APP_DIR#g" "$src" > "$tmp"
    # nginx older than 1.25.1 has no standalone "http2 on;"
    local ver; ver="$(nginx -v 2>&1 | sed 's/.*\///' | cut -d' ' -f1)"
    if [ "$(printf '%s\n%s\n' 1.25.1 "$ver" | sort -V | head -1)" != "1.25.1" ]; then
      sed -i -e '/^[[:space:]]*http2 on;/d' -e 's/^\([[:space:]]*listen \(\[::\]:\)\?443 ssl\);/\1 http2;/' "$tmp"
    fi
  fi

  install -m 644 "$tmp" "$SITE_AVAIL"; rm -f "$tmp"
  ln -s "$SITE_AVAIL" "$SITE_ENABLED"
  if nginx -t; then
    systemctl reload nginx
    echo "${G}nginx site $DOMAIN installed and nginx reloaded.${N}"
  else
    rm -f "$SITE_ENABLED" "$SITE_AVAIL"
    if [ -n "$backup" ]; then install -m 644 "$backup" "$SITE_AVAIL"; ln -s "$SITE_AVAIL" "$SITE_ENABLED"; fi   # put the step-A placeholder back
    echo "${R}nginx -t failed: the new site was removed again and nginx was NOT reloaded. Nothing changed.${N}"; exit 1
  fi
}

install_supervisor() {
  have supervisorctl || { echo "${R}supervisor not installed${N}"; exit 1; }
  local dest="/etc/supervisor/conf.d/$SUPERVISOR_PROGRAM.conf"
  [ -e "$dest" ] && { echo "${R}$dest already exists: not overwriting.${N}"; exit 1; }
  supervisorctl status 2>/dev/null | grep -q "$SUPERVISOR_PROGRAM" && { echo "${R}A program named $SUPERVISOR_PROGRAM is already loaded.${N}"; exit 1; }
  grep -qE '^QUEUE_CONNECTION=database' "$APP_DIR/back/.env" 2>/dev/null || echo "${Y}warning: back/.env does not have QUEUE_CONNECTION=database; the worker would have nothing to do${N}"
  sed -e "s#__APP_DIR__#$APP_DIR#g" -e "s#__WEB_USER__#$WEB_USER#g" "$DEPLOY_DIR/supervisor/$SUPERVISOR_PROGRAM.conf" > "$dest"
  chmod 644 "$dest"
  supervisorctl reread
  supervisorctl update          # starts only the NEW program; the others are left alone
  sleep 3
  supervisorctl status | grep "$SUPERVISOR_PROGRAM" || true
  echo "${G}Worker installed. Log: /var/log/supervisor/$SUPERVISOR_PROGRAM.log${N}"
}

case "$what" in
  nginx-http)  install_nginx http ;;
  nginx-ssl)   install_nginx ssl ;;
  supervisor)  install_supervisor ;;
  *) echo "usage: $0 nginx-http | nginx-ssl | supervisor"; exit 2 ;;
esac
