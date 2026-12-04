#!/usr/bin/env bash
# Mise à jour des images Docker (MariaDB, Redis, WordPress), précédée d'une sauvegarde.
# Les extensions et WordPress lui-même se mettent à jour depuis l'admin ou via wp-cli.
source "$(dirname "${BASH_SOURCE[0]}")/_common.sh"

"$(dirname "${BASH_SOURCE[0]}")/backup.sh"
log "Téléchargement des nouvelles images"
"${COMPOSE[@]}" pull db redis wordpress
log "Redémarrage des conteneurs mis à jour"
"${COMPOSE[@]}" up -d
log "Vidage du cache Redis (modèles du thème, réglages)"
"${COMPOSE[@]}" --profile tools run --rm wpcli cache flush || true
"${COMPOSE[@]}" ps
log "Pense à vérifier la boutique (accueil, fiche produit, commande test)."
