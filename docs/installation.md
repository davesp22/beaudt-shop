# Installation sur le Synology DS224+

Durée : environ 1 heure. Le site actuel reste en ligne pendant toute l'opération.

## 1. Prérequis

- DSM 7.2 ou plus récent, avec **Container Manager** installé (Centre de paquets).
- SSH activé temporairement : Panneau de configuration > Terminal et SNMP > Activer le service SSH.
- Un dossier partagé pour le projet, par exemple `/volume1/docker/beaudt-shop`.
- Un dossier pour les sauvegardes, par exemple `/volume1/backups/beaudt`.

## 2. Récupérer le code

```bash
ssh <ton-utilisateur>@<ip-du-nas>
cd /volume1/docker
sudo git clone https://github.com/<compte>/beaudt-shop.git
cd beaudt-shop/docker
```

Sans Git sur le NAS : télécharge l'archive ZIP du dépôt et dépose-la dans `/volume1/docker/beaudt-shop` avec File Station.

## 3. Configurer

```bash
sudo cp .env.example .env
sudo chmod 600 .env
openssl rand -base64 24   # à lancer deux fois : DB_PASSWORD et DB_ROOT_PASSWORD
sudo vi .env
```

Pour la **phase privée** :

- `SITE_URL=http://<ip-du-nas>:8088`
- `BIND_ADDR=<ip-du-nas>` (le port 8088 ne doit **pas** être redirigé sur la box)
- `WP_ENVIRONMENT=staging`

## 4. Démarrer

```bash
sudo docker compose up -d
sudo docker compose ps        # db doit être "healthy", wordpress "running"
```

Ouvre `http://<ip-du-nas>:8088` depuis un ordinateur du réseau local (ou via Tailscale) et termine l'installation de WordPress :

- langue Français, titre « Beaud't Nails » ;
- identifiant administrateur **différent de « admin »**, mot de passe long généré ;
- coche « Demander aux moteurs de recherche de ne pas indexer ce site » pendant la phase privée.

Alternative sans SSH : Container Manager > Projet > Créer, chemin `/volume1/docker/beaudt-shop/docker`, source « Utiliser le fichier compose.yaml existant ».

## 5. Extensions de base

```bash
sudo docker compose --profile tools run --rm wpcli plugin install woocommerce redis-cache --activate
sudo docker compose --profile tools run --rm wpcli redis enable
sudo docker compose --profile tools run --rm wpcli theme install twentytwentyfive
sudo docker compose --profile tools run --rm wpcli theme activate beaudt
sudo docker compose --profile tools run --rm wpcli plugin activate beaudt-core
```

Les autres extensions (paiement, SMTP, SEO, sécurité) sont ajoutées en semaines 2 et 3, une par une.

## 6. Sauvegardes

Voir [sauvegardes.md](sauvegardes.md). À mettre en place **avant** toute mise en ligne.

## 7. Bascule en production (semaine 4, après validation)

1. Sauvegarde complète de la boutique **et** du site actuel.
2. Dans `.env` : `SITE_URL=https://beaudt-institut.familyds.com`, `BIND_ADDR=127.0.0.1`, `WP_ENVIRONMENT=production`, `FORCE_SSL_ADMIN=1`, puis `sudo docker compose up -d`.
3. Certificat : Panneau de configuration > Sécurité > Certificat > Ajouter > Let's Encrypt pour `beaudt-institut.familyds.com`.
4. Reverse proxy : Panneau de configuration > Portail de connexion > Avancé > Proxy inversé > Créer :
   - Source : HTTPS, `beaudt-institut.familyds.com`, port 443, HSTS activé ;
   - Destination : HTTP, `localhost`, port 8088 ;
   - En-têtes personnalisés : ajouter `X-Forwarded-Proto` = `$scheme` s'il n'y est pas.
5. Désactiver l'ancien hôte virtuel du site actuel (Web Station) sans le supprimer : c'est le retour arrière.
6. Box : rediriger les ports 80 et 443 vers le NAS (s'ils ne le sont pas déjà).
7. Décocher « ne pas indexer » dans WordPress.
