#!/usr/bin/env bash
# Préparation du NAS. Sans risque à relancer :
#   sudo bash scripts/init.sh            (IP locale du NAS détectée automatiquement)
#   sudo bash scripts/init.sh 192.168.x.y (pour forcer une IP)
# - crée docker/.env à partir de .env.example, avec des mots de passe aléatoires ;
# - si .env existe : met à jour l'IP (SITE_URL, BIND_ADDR) si elle a changé, sans toucher aux mots de passe ;
# - crée les dossiers de données et de sauvegarde avec les bons propriétaires.
set -euo pipefail

REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DOCKER_DIR="$REPO_DIR/docker"
ENV_FILE="$DOCKER_DIR/.env"

[[ $EUID -eq 0 ]] || { echo "Lance ce script avec sudo : sudo bash scripts/init.sh" >&2; exit 1; }

# Mot de passe alphanumérique de 32 caractères (pas de caractère spécial qui casserait le .env).
genpw() { LC_ALL=C tr -dc 'A-Za-z0-9' </dev/urandom | head -c 32 || true; }

# Toutes les IPv4 de la machine, une par ligne (ip, sinon ifconfig, sinon le noyau).
local_ips() {
  if command -v ip >/dev/null 2>&1; then
    ip -4 -o addr show 2>/dev/null | sed -n 's/.* inet \([0-9.]*\)\/.*/\1/p'
  elif command -v ifconfig >/dev/null 2>&1; then
    ifconfig 2>/dev/null | sed -n 's/.*inet \(addr:\)\{0,1\}\([0-9.]*\).*/\2/p'
  else
    awk '/\|--/ {ip=$2} /\/32 host LOCAL/ {print ip}' /proc/net/fib_trie 2>/dev/null | sort -u
  fi
}

# IP du réseau local : celle de la route par défaut, sinon la première adresse privée hors Docker.
detect_ip() {
  local ip=""
  if command -v ip >/dev/null 2>&1; then
    ip="$(ip -4 route get 1.1.1.1 2>/dev/null | sed -n 's/.* src \([0-9.]*\).*/\1/p' | head -n1)"
  fi
  if [[ -z "$ip" ]]; then
    # Priorité aux réseaux domestiques, en écartant la boucle locale et les ponts Docker (172.16-31).
    ip="$( { local_ips | grep -E '^(192\.168|10)\.'; local_ips | grep -vE '^(127|169\.254)\.|^172\.(1[6-9]|2[0-9]|3[01])\.'; } | head -n1 || true)"
  fi
  printf '%s' "$ip"
}

ip_exists() { local_ips | grep -qx "$1"; }

NAS_IP="${1:-$(detect_ip)}"
if [[ ! "$NAS_IP" =~ ^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
  echo "Impossible de détecter l'IP du NAS. Relance avec : sudo bash scripts/init.sh 192.168.x.y" >&2
  exit 1
fi
if ! ip_exists "$NAS_IP"; then
  echo "L'adresse $NAS_IP n'existe pas sur ce NAS. Adresses disponibles :" >&2
  local_ips | grep -v '^127\.' | sed 's/^/  /' >&2
  exit 1
fi

set_var() { sed -i "s#^$1=.*#$1=$2#" "$ENV_FILE"; }

if [[ ! -f "$ENV_FILE" ]]; then
  cp "$DOCKER_DIR/.env.example" "$ENV_FILE"
  chmod 600 "$ENV_FILE"
  set_var WP_ENVIRONMENT staging
  set_var DB_PASSWORD "$(genpw)"
  set_var DB_ROOT_PASSWORD "$(genpw)"
  set_var SITE_URL "http://$NAS_IP:8088"
  set_var BIND_ADDR "$NAS_IP"
  echo "docker/.env créé : http://$NAS_IP:8088, mots de passe générés."
else
  CURRENT_BIND="$(sed -n 's/^BIND_ADDR=//p' "$ENV_FILE")"
  if [[ "$CURRENT_BIND" == "127.0.0.1" ]]; then
    echo "docker/.env en mode production (BIND_ADDR=127.0.0.1) : IP inchangée."
  elif [[ "$CURRENT_BIND" != "$NAS_IP" ]]; then
    PORT="$(sed -n 's/^HTTP_PORT=//p' "$ENV_FILE")"
    set_var SITE_URL "http://$NAS_IP:${PORT:-8088}"
    set_var BIND_ADDR "$NAS_IP"
    echo "docker/.env : IP mise à jour ($CURRENT_BIND → $NAS_IP). Mots de passe inchangés."
  else
    echo "docker/.env déjà à jour ($NAS_IP)."
  fi
fi

# shellcheck disable=SC1090
set -a; source "$ENV_FILE"; set +a

# Le démon Docker de Synology refuse de créer lui-même les dossiers des volumes.
mkdir -p "$DOCKER_DIR/data/db" "$DOCKER_DIR/data/wordpress" "${BACKUP_DIR:-/volume1/backups/beaudt}"
chown 999:999 "$DOCKER_DIR/data/db"          # utilisateur mysql de l'image MariaDB
chown 33:33 "$DOCKER_DIR/data/wordpress"     # utilisateur www-data de l'image WordPress
chmod 700 "${BACKUP_DIR:-/volume1/backups/beaudt}"
chmod +x "$REPO_DIR"/scripts/*.sh

echo "Dossiers prêts. Démarrage : cd $DOCKER_DIR && sudo docker compose up -d"
