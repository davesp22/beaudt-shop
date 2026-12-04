#!/usr/bin/env bash
# Sauvegarde complète : base de données + wp-content (médias, extensions, réglages).
# À planifier chaque nuit dans DSM > Panneau de configuration > Planificateur de tâches (utilisateur root).
# Hyper Backup copie ensuite BACKUP_DIR vers le disque USB et une destination hors site.
source "$(dirname "${BASH_SOURCE[0]}")/_common.sh"

: "${BACKUP_DIR:?BACKUP_DIR manquant dans .env}"
KEEP_DAYS="${BACKUP_KEEP_DAYS:-14}"
STAMP="$(date '+%Y%m%d-%H%M%S')"
DEST="$BACKUP_DIR/$STAMP"
mkdir -p "$DEST"
chmod 700 "$BACKUP_DIR" "$DEST"

log "Dump de la base $DB_NAME"
"${COMPOSE[@]}" exec -T db sh -c \
  'exec mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" --single-transaction --quick --routines --triggers --databases "$MARIADB_DATABASE"' \
  | gzip -9 > "$DEST/db.sql.gz"

log "Archive de wp-content"
tar -czf "$DEST/wp-content.tar.gz" \
  -C "$DOCKER_DIR/data/wordpress" \
  --exclude='wp-content/cache' --exclude='wp-content/upgrade' \
  wp-content

# Contrôles : archives lisibles et non vides
gzip -t "$DEST/db.sql.gz"
tar -tzf "$DEST/wp-content.tar.gz" >/dev/null
[[ -s "$DEST/db.sql.gz" ]] || { log "Erreur : dump vide"; exit 1; }
( cd "$DEST" && sha256sum db.sql.gz wp-content.tar.gz > SHA256SUMS )

log "Rotation : suppression des sauvegardes de plus de $KEEP_DAYS jours"
find "$BACKUP_DIR" -mindepth 1 -maxdepth 1 -type d -name '20*' -mtime +"$KEEP_DAYS" -exec rm -rf {} +

log "Sauvegarde terminée : $DEST ($(du -sh "$DEST" | cut -f1))"
