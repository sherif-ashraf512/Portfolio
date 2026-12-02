#!/usr/bin/env bash
# Shared settings + helpers for the deploy scripts. Edit the values in the first block if you ever move things.

DOMAIN="${DOMAIN:-sherifashraf.inxhub.online}"
APP_DIR="${APP_DIR:-/var/www/Portfolio}"          # contains front/ and back/
DB_NAME="${DB_NAME:-sherif_portfolio}"
DB_USER="${DB_USER:-sherif_portfolio}"
SUPERVISOR_PROGRAM="sherifashraf-portfolio-worker"
NGINX_SITE="$DOMAIN"
WEB_USER="${WEB_USER:-www-data}"                  # the user php-fpm and the queue worker run as
ACME_ROOT="${ACME_ROOT:-/var/www/certbot}"        # folder nginx serves /.well-known/acme-challenge/ from

DEPLOY_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

if [ -t 1 ]; then G=$'\e[32m'; R=$'\e[31m'; Y=$'\e[33m'; B=$'\e[1m'; N=$'\e[0m'; else G=; R=; Y=; B=; N=; fi
ok()    { echo "  ${G}[ OK ]${N} $*"; }
bad()   { echo "  ${R}[FAIL]${N} $*"; BLOCKERS=$((BLOCKERS + 1)); }
warn()  { echo "  ${Y}[WARN]${N} $*"; WARNINGS=$((WARNINGS + 1)); }
info()  { echo "         $*"; }
title() { echo; echo "${B}== $* ==${N}"; }
have()  { command -v "$1" >/dev/null 2>&1; }
BLOCKERS=0
WARNINGS=0

# Who is listening on a TCP port right now? (empty output = free)
port_listeners() {
  if have ss; then ss -H -ltnp "sport = :$1" 2>/dev/null
  elif have netstat; then netstat -ltnp 2>/dev/null | awk -v p=":$1\$" '$4 ~ p'
  else echo "no ss/netstat available"; fi
}

# php-fpm unix sockets that exist on this box (several PHP versions can live side by side)
php_fpm_sockets() { ls /run/php/php*-fpm.sock 2>/dev/null || true; }

need_root() { [ "$(id -u)" -eq 0 ] || { echo "${R}Run this as root (sudo).${N}"; exit 1; }; }
