#!/usr/bin/env bash
# Préparation du premier démarrage sur le NAS, à lancer une seule fois :
#   sudo bash scripts/init.sh 192.168.1.10      (l'adresse IP locale du NAS)
# - crée docker/.env à partir de .env.example, avec des mots de passe aléatoires ;
# - crée les dossiers de données et de sauvegarde avec les bons propriétaires.
# Relancer le script ne touche pas à un .env existant.
set -euo pipefail

REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DOCKER_DIR="$REPO_DIR/docker"
ENV_FILE="$DOCKER_DIR/.env"

[[ $EUID -eq 0 ]] || { echo "Lance ce script avec sudo : sudo bash scripts/init.sh <IP-du-NAS>" >&2; exit 1; }

# Mot de passe alphanumérique de 32 caractères (pas de caractère spécial qui casserait le .env).
genpw() { LC_ALL=C tr -dc 'A-Za-z0-9' </dev/urandom | head -c 32; }

if [[ -f "$ENV_FILE" ]]; then
  echo "docker/.env existe déjà : je le garde tel quel."
else
  NAS_IP="${1:-}"
  if [[ -z "$NAS_IP" ]]; then
    NAS_IP="$(ip -4 route get 1.1.1.1 2>/dev/null | sed -n 's/.* src \([0-9.]*\).*/\1/p' || true)"
  fi
  if [[ ! "$NAS_IP" =~ ^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
    echo "Impossible de deviner l'IP du NAS. Relance avec : sudo bash scripts/init.sh 192.168.x.y" >&2
    exit 1
  fi
  sed -e "s#^SITE_URL=.*#SITE_URL=http://$NAS_IP:8088#" \
      -e "s#^BIND_ADDR=.*#BIND_ADDR=$NAS_IP#" \
      -e "s#^WP_ENVIRONMENT=.*#WP_ENVIRONMENT=staging#" \
      -e "s#^DB_PASSWORD=.*#DB_PASSWORD=$(genpw)#" \
      -e "s#^DB_ROOT_PASSWORD=.*#DB_ROOT_PASSWORD=$(genpw)#" \
      "$DOCKER_DIR/.env.example" > "$ENV_FILE"
  chmod 600 "$ENV_FILE"
  echo "docker/.env créé (phase privée : http://$NAS_IP:8088, mots de passe générés)."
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
