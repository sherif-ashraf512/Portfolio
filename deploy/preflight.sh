#!/usr/bin/env bash
# READ-ONLY check of the server before anything is installed or started.
# It changes nothing: it only looks (ports, nginx, PHP, MySQL, supervisor, SSL tool, folders).
#   sudo bash /var/www/Portfolio/deploy/preflight.sh
set -uo pipefail
. "$(dirname "$0")/lib.sh"

echo "${B}Preflight for https://$DOMAIN  (app in $APP_DIR)${N}"

title "1. Ports (nothing new may be taken over)"
info "This deployment opens NO new port of its own:"
info "  - nginx serves 80/443 together with your other sites (already in use is EXPECTED)"
info "  - PHP-FPM is reached through a unix socket, MySQL is used on its existing 3306"
info "  - the supervisor queue worker only talks to MySQL, it listens on nothing"
for p in 80 443 3306; do
  l="$(port_listeners "$p")"
  if [ -n "$l" ]; then
    ok "port $p is in use (expected):"; echo "$l" | sed 's/^/           /'
  else
    case "$p" in
      80|443) warn "port $p is free: is nginx running? (systemctl status nginx)";;
      3306)   warn "nothing on 3306: MySQL may use a socket only, or another port";;
    esac
  fi
done
# the dev ports of this project must NOT be needed in production; just report if something else sits there
for p in 8000 8001 4173 5173; do
  l="$(port_listeners "$p")"
  [ -n "$l" ] && info "note: something already listens on $p (not used by this deployment): $(echo "$l" | awk '{print $NF}' | head -1)"
done

title "2. DNS"
if have dig; then ips="$(dig +short "$DOMAIN" A | tr '\n' ' ')"; elif have getent; then ips="$(getent ahostsv4 "$DOMAIN" | awk '{print $1}' | sort -u | tr '\n' ' ')"; else ips=""; fi
mine="$(hostname -I 2>/dev/null)"
if [ -z "$ips" ]; then bad "$DOMAIN does not resolve yet (add the A record first)"
else
  ok "$DOMAIN -> $ips"; info "this server's addresses: ${mine:-unknown}"
  case " $mine " in *" ${ips%% *} "*) ok "the record points at this machine";; *) warn "the record is not one of this machine's addresses (fine behind a proxy/Cloudflare or NAT, otherwise fix DNS)";; esac
fi

title "3. nginx"
if have nginx; then
  ok "nginx $(nginx -v 2>&1 | sed 's/.*\///')"
  if nginx -t >/dev/null 2>&1; then ok "current configuration is valid"; else warn "nginx -t already fails BEFORE we touch anything:"; nginx -t 2>&1 | sed 's/^/           /'; fi
  hits="$(nginx -T 2>/dev/null | grep -nE "server_name[^;]*[[:space:]]$DOMAIN([[:space:];])" || true)"
  if [ -n "$hits" ]; then bad "$DOMAIN is already a server_name in the nginx config:"; echo "$hits" | sed 's/^/           /'; else ok "no existing server block for $DOMAIN"; fi
  [ -e "/etc/nginx/sites-enabled/$NGINX_SITE" ] && warn "/etc/nginx/sites-enabled/$NGINX_SITE already exists"
  [ -e "/etc/nginx/sites-available/$NGINX_SITE" ] && warn "/etc/nginx/sites-available/$NGINX_SITE already exists (the installer will not overwrite it)"
  nginx -T 2>/dev/null | grep -nE "listen[^;]*(80|443)[^;]*default_server" | head -3 | sed 's/^/           default_server: /'
else bad "nginx is not installed"; fi

title "4. PHP"
if have php; then
  v="$(php -r 'echo PHP_VERSION;')"
  if php -r 'exit(version_compare(PHP_VERSION,"8.3.0",">=")?0:1);'; then ok "php $v (needs >= 8.3)"; else bad "php $v is too old (needs >= 8.3)"; fi
  miss=""; for e in mbstring pdo_mysql fileinfo gd exif openssl tokenizer xml ctype curl; do php -m | grep -qix "$e" || miss="$miss $e"; done
  [ -z "$miss" ] && ok "required extensions present" || bad "missing PHP extensions:$miss"
  php -r 'exit((function_exists("gd_info") && (gd_info()["WebP Support"] ?? false)) ? 0 : 1);' && ok "GD has WebP support (image conversion needs it)" || bad "GD without WebP support: project images cannot be converted"
  s="$(php_fpm_sockets)"; if [ -n "$s" ]; then ok "php-fpm sockets:"; echo "$s" | sed 's/^/           /'; else bad "no php-fpm socket under /run/php (is php-fpm running?)"; fi
else bad "php (CLI) is not installed"; fi
have composer && ok "composer $(composer --version 2>/dev/null | awk '{print $3}')" || bad "composer is not installed (needed for the backend)"
if have node; then
  if node -e 'const [a,b]=process.versions.node.split(".").map(Number);process.exit((a===20&&b>=19)||(a===22&&b>=12)||a>22?0:1)'; then ok "node $(node -v) / npm $(npm -v 2>/dev/null)"; else bad "node $(node -v) is too old for Vite 8 (needs 20.19+ or 22.12+)"; fi
else warn "node is not installed: build the frontend on your PC and upload front/dist instead (see README)"; fi

title "5. MySQL"
if have mysql; then
  if mysql -e "SELECT VERSION();" >/dev/null 2>&1; then
    ok "connected as the current user: $(mysql -N -e 'SELECT VERSION();')"
    mysql -N -e "SHOW DATABASES LIKE '$DB_NAME';" | grep -q . && warn "database '$DB_NAME' already exists (mysql-setup.sh will refuse to touch it)" || ok "database '$DB_NAME' is free"
    [ "$(mysql -N -e "SELECT COUNT(*) FROM mysql.user WHERE User='$DB_USER';")" -gt 0 ] && warn "MySQL user '$DB_USER' already exists" || ok "MySQL user '$DB_USER' is free"
  else warn "cannot open a MySQL session as this user (run as root with socket auth, or give mysql-setup.sh a login)"; fi
else bad "mysql client is not installed"; fi

title "6. supervisor"
if have supervisorctl; then
  ok "supervisor present"
  supervisorctl status 2>/dev/null | sed 's/^/           /' | head -15
  supervisorctl status 2>/dev/null | grep -q "$SUPERVISOR_PROGRAM" && warn "a program named $SUPERVISOR_PROGRAM already exists"
  [ -d /etc/supervisor/conf.d ] && ok "config folder: /etc/supervisor/conf.d" || warn "no /etc/supervisor/conf.d (path differs on this distro)"
else bad "supervisor is not installed (apt install supervisor)"; fi

title "7. SSL certificates"
found=0
for t in certbot acme.sh lego caddy; do have "$t" && { ok "found: $t"; found=1; }; done
[ -x "$HOME/.acme.sh/acme.sh" ] && { ok "found: ~/.acme.sh/acme.sh"; found=1; }
[ "$found" -eq 0 ] && warn "no known certificate tool found: tell me which one issues your certificates"
for d in "/etc/letsencrypt/live/$DOMAIN" "$HOME/.acme.sh/${DOMAIN}_ecc" "$HOME/.acme.sh/$DOMAIN"; do [ -d "$d" ] && ok "certificate files already exist in $d"; done
[ -d "$ACME_ROOT" ] && ok "$ACME_ROOT exists (webroot for the challenge)" || info "$ACME_ROOT does not exist yet (install-configs.sh creates it)"

title "8. Project files"
if [ -d "$APP_DIR" ]; then
  ok "$APP_DIR exists (owner: $(stat -c '%U:%G' "$APP_DIR"))"
  for f in back/artisan back/composer.json front/package.json deploy/deploy.sh; do [ -e "$APP_DIR/$f" ] && ok "$f" || bad "$APP_DIR/$f is missing"; done
  [ -f "$APP_DIR/back/.env" ] && ok "back/.env exists" || info "back/.env not created yet (copy deploy/env/back.env.production.example)"
  [ -f "$APP_DIR/front/.env.production" ] && ok "front/.env.production exists" || info "front/.env.production not created yet"
  [ -d "$APP_DIR/back/vendor" ] && info "back/vendor is already there (deploy.sh will refresh it)"
else bad "$APP_DIR does not exist"; fi
id "$WEB_USER" >/dev/null 2>&1 && ok "user $WEB_USER exists" || bad "user $WEB_USER does not exist (set WEB_USER=...)"

echo
if [ "$BLOCKERS" -gt 0 ]; then echo "${R}${B}$BLOCKERS blocker(s), $WARNINGS warning(s): fix the [FAIL] lines before continuing.${N}"; exit 1
else echo "${G}${B}No blockers${N} ($WARNINGS warning(s)). Review the [WARN] lines, then continue with step 2 of deploy/README.md."; fi
