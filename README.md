# Beaud't Nails — boutique

Boutique de Press On Nails auto-hébergée sur un Synology DS224+ : WordPress + WooCommerce en conteneurs Docker, puis (Phase 2) un studio IA privé qui transforme les photos en fiches produits.

## Contenu du dépôt

| Dossier | Rôle |
| --- | --- |
| `docker/` | Pile Docker Compose : WordPress (PHP 8.3, Apache), MariaDB 11.4, Redis, wp-cli |
| `wp-content/themes/beaudt` | Thème enfant de Twenty Twenty-Five (charte Beaud't) |
| `wp-content/plugins/beaudt-core` | Extension maison : attributs, statuts de fabrication, TWINT manuel, tailles |
| `scripts/` | Sauvegarde, restauration, mise à jour |
| `docs/` | Installation, sécurité, sauvegardes |

## Démarrage rapide

```bash
sudo bash scripts/init.sh   # crée .env (IP détectée), mots de passe et dossiers
cd docker && sudo docker compose up -d
```

Le guide complet pour le NAS est dans [docs/installation.md](docs/installation.md).

## Principes

- **Rien n'est exposé à internet pendant la construction** : le site tourne d'abord sur le réseau local ou via Tailscale. Le site actuel n'est pas touché avant la bascule validée.
- **Les secrets ne sont jamais dans Git** : `docker/.env` et `docker/data/` sont ignorés.
- **Le code maison est versionné** (thème, extension) et monté en lecture seule dans le conteneur ; WordPress, les extensions tierces et les médias vivent dans `docker/data/` et sont sauvegardés par `scripts/backup.sh`.
