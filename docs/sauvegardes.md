# Sauvegardes

Règle 3-2-1 : la boutique sur le NAS, une copie sur un disque USB, une copie hors du domicile.

## 1. Sauvegarde quotidienne

`scripts/backup.sh` crée chaque nuit un dossier daté dans `BACKUP_DIR` :

- `db.sql.gz` : toute la base (produits, commandes, clientes, réglages) ;
- `wp-content.tar.gz` : médias, extensions, thèmes ;
- `SHA256SUMS` : empreintes pour vérifier l'intégrité.

Les sauvegardes de plus de `BACKUP_KEEP_DAYS` jours (14 par défaut) sont supprimées.

Planification : DSM > Panneau de configuration > Planificateur de tâches > Créer > Tâche planifiée > Script défini par l'utilisateur, utilisateur `root`, tous les jours à 03:00 :

```bash
/volume1/docker/beaudt-shop/scripts/backup.sh >> /volume1/backups/beaudt/backup.log 2>&1
```

Coche « Envoyer les détails par email » en cas d'erreur.

## 2. Copie sur disque USB

Hyper Backup > Créer > Tâche de sauvegarde des données > Dossier local et USB : source `/volume1/backups/beaudt`, tous les jours à 04:00, rotation activée.

## 3. Copie hors site

Au choix, sans abonnement : un deuxième disque USB échangé une fois par mois chez un proche, ou Hyper Backup vers un autre ordinateur ou NAS d'un proche.

## 4. Tester la restauration

Une sauvegarde jamais restaurée n'est pas une sauvegarde. Avant la mise en ligne, puis une fois par trimestre :

```bash
sudo /volume1/docker/beaudt-shop/scripts/restore.sh /volume1/backups/beaudt/<dossier>
```

Le script vérifie les empreintes, demande confirmation, fait une sauvegarde de sécurité de l'état actuel, puis restaure.
