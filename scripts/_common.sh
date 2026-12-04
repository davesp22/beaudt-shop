#!/usr/bin/env bash
# Fonctions partagées par les scripts d'exploitation.
set -euo pipefail

REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DOCKER_DIR="$REPO_DIR/docker"
ENV_FILE="$DOCKER_DIR/.env"

[[ -f "$ENV_FILE" ]] || { echo "Erreur : $ENV_FILE introuvable (copier .env.example)." >&2; exit 1; }
# shellcheck disable=SC1090
set -a; source "$ENV_FILE"; set +a

# Synology : "docker compose" (Container Manager récent) ou "docker-compose"
if docker compose version >/dev/null 2>&1; then
  COMPOSE=(docker compose --project-directory "$DOCKER_DIR" --env-file "$ENV_FILE" -f "$DOCKER_DIR/compose.yaml")
elif command -v docker-compose >/dev/null 2>&1; then
  COMPOSE=(docker-compose --project-directory "$DOCKER_DIR" --env-file "$ENV_FILE" -f "$DOCKER_DIR/compose.yaml")
else
  echo "Erreur : ni 'docker compose' ni 'docker-compose' n'est disponible." >&2; exit 1
fi

log() { printf '[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"; }
