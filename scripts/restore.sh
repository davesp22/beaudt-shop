#!/usr/bin/env bash
# Restauration d'une sauvegarde créée par backup.sh.
# Usage : scripts/restore.sh /volume1/backups/beaudt/20261204-030000
# ATTENTION : remplace la base et wp-content actuels (une sauvegarde de sécurité est faite avant).
source "$(dirname "${BASH_SOURCE[0]}")/_common.sh"

SRC="${1:-}"
[[ -n "$SRC" && -d "$SRC" ]] || { echo "Usage : $0 <dossier de sauvegarde>" >&2; exit 1; }
[[ -f "$SRC/db.sql.gz" && -f "$SRC/wp-content.tar.gz" ]] || { echo "Erreur : archives manquantes dans $SRC" >&2; exit 1; }

log "Vérification des empreintes"
( cd "$SRC" && sha256sum -c SHA256SUMS )

read -r -p "Remplacer la boutique actuelle par la sauvegarde $(basename "$SRC") ? Tape OUI : " answer
[[ "$answer" == "OUI" ]] || { echo "Annulé."; exit 1; }

log "Sauvegarde de sécurité de l'état actuel"
"$(dirname "${BASH_SOURCE[0]}")/backup.sh"

log "Arrêt de WordPress"
"${COMPOSE[@]}" stop wordpress

log "Restauration de la base"
gunzip -c "$SRC/db.sql.gz" | "${COMPOSE[@]}" exec -T db sh -c \
  'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD"'

log "Restauration de wp-content"
WP_DIR="$DOCKER_DIR/data/wordpress"
mv "$WP_DIR/wp-content" "$WP_DIR/wp-content.before-restore-$(date '+%Y%m%d-%H%M%S')"
tar -xzf "$SRC/wp-content.tar.gz" -C "$WP_DIR"
chown -R 33:33 "$WP_DIR/wp-content"

log "Redémarrage de WordPress"
"${COMPOSE[@]}" start wordpress
log "Restauration terminée. L'ancien wp-content est conservé à côté (wp-content.before-restore-*)."
