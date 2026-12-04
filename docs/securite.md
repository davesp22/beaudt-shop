# Sécurité

La boutique est la seule partie du NAS exposée à internet. Tout le reste (DSM, studio IA, bases) reste privé.

## Ce que fait la configuration

- MariaDB et Redis sont sur un réseau Docker **interne**, sans accès à internet ni depuis internet.
- WordPress n'écoute que sur `127.0.0.1` en production : seul le reverse proxy DSM l'atteint.
- `no-new-privileges` sur tous les conteneurs ; Redis en lecture seule.
- Éditeur de fichiers de l'admin WordPress désactivé (`DISALLOW_FILE_EDIT`).
- Mises à jour mineures de WordPress automatiques.
- Apache : pas de listing de dossiers, XML-RPC bloqué, fichiers sensibles inaccessibles, aucun PHP exécuté depuis `uploads/`.

## À faire dans DSM

- [ ] Compte `admin` DSM désactivé, double authentification sur ton compte.
- [ ] Ports d'administration DSM (5000/5001) **non** redirigés sur la box.
- [ ] Sécurité > Protection : blocage automatique activé (10 tentatives en 5 minutes).
- [ ] SSH désactivé hors maintenance.
- [ ] Mises à jour DSM automatiques la nuit (correctifs importants).

## À faire dans WordPress

- [ ] Administrateur avec identifiant non devinable et double authentification (extension Two Factor ou Wordfence).
- [ ] Pare-feu applicatif : Wordfence (gratuit) **ou** CrowdSec, pas les deux.
- [ ] Mises à jour automatiques des extensions activées.
- [ ] Une dizaine d'extensions au maximum, uniquement depuis wordpress.org, jamais de version « nulled ».
- [ ] Surveillance : UptimeRobot (gratuit) sur la page d'accueil, alerte sur le téléphone.

## Note sur les en-têtes HTTP

Les en-têtes de sécurité définis dans `docker/apache/security.conf` ne s'appliquent que si le module Apache `headers` est actif dans l'image. Sinon, les ajouter dans les en-têtes personnalisés du reverse proxy DSM. À vérifier au premier démarrage avec `curl -I`.
