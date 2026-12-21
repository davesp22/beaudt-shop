# Installation sur le Synology DS224+

Durée : environ 1 heure. Le site actuel reste en ligne pendant toute l'opération.

## 1. Prérequis

- DSM 7.2 ou plus récent, avec **Container Manager** installé (Centre de paquets).
- SSH activé temporairement : Panneau de configuration > Terminal et SNMP > Activer le service SSH.
- Un dossier partagé pour le projet, par exemple `/volume1/docker/beaudt-shop`.
- Un dossier pour les sauvegardes, par exemple `/volume1/backups/beaudt`.

## 2. Récupérer le code

DSM n'a pas Git par défaut (`git: command not found`). Trois façons de faire, au choix.

**Option A : paquet Git Server (recommandé, une seule fois).** Centre de paquets > rechercher « Git Server » > Installer. Le paquet ajoute la commande `git` au NAS, sans rien exposer de plus. Ensuite :

```bash
ssh <ton-utilisateur>@<ip-du-nas>
cd /volume1/docker
sudo git clone https://github.com/davesp22/beaudt-shop.git
cd beaudt-shop/docker
```

Si `sudo git` n'est toujours pas trouvé, ferme et rouvre la session SSH, ou utilise le chemin complet `sudo /var/packages/Git/target/bin/git`.

**Option B : Git dans un conteneur, sans rien installer.**

```bash
cd /volume1/docker
sudo docker run --rm -it -v /volume1/docker:/git alpine/git clone https://github.com/davesp22/beaudt-shop.git
cd beaudt-shop/docker
```

Pour les mises à jour du code plus tard : `sudo docker run --rm -it -v /volume1/docker/beaudt-shop:/git alpine/git pull`.

**Option C : archive ZIP, sans Git.** Sur github.com/davesp22/beaudt-shop (connecté à ton compte) : Code > Download ZIP. Décompresse-la dans `/volume1/docker/beaudt-shop` avec File Station. Il faudra refaire ce geste à chaque mise à jour du code.

**Identifiants (options A et B).** Le dépôt est privé : Git demande ton nom d'utilisateur GitHub, puis un jeton à la place du mot de passe. Crée-le sur github.com > Settings > Developer settings > Personal access tokens > Fine-grained tokens, limité au dépôt `beaudt-shop`, droit « Contents : Read-only ».

## 3. Préparer

Depuis le dossier `beaudt-shop` :

```bash
cd /volume1/docker/beaudt-shop
sudo bash scripts/init.sh
```

Le script détecte tout seul l'adresse IP locale du NAS et vérifie qu'elle existe bien sur la machine. Pour en imposer une autre : `sudo bash scripts/init.sh 192.168.x.y`. Il :

- crée `docker/.env` pour la **phase privée** (`SITE_URL=http://<ip>:8088`, `BIND_ADDR=<ip>`, `WP_ENVIRONMENT=staging`) avec deux mots de passe de base de données aléatoires ;
- si `.env` existe déjà, met seulement l'IP à jour quand elle a changé, sans toucher aux mots de passe (et ne change rien en production, quand `BIND_ADDR=127.0.0.1`) ;
- crée `docker/data/db`, `docker/data/wordpress` et le dossier de sauvegarde avec les bons propriétaires (le Docker de Synology ne les crée pas tout seul).

Tu peux le relancer sans risque, par exemple si l'IP du NAS change.

Le port 8088 ne doit **pas** être redirigé sur ta box : le site reste visible uniquement chez toi (ou via Tailscale).
Sans `.env`, `docker compose` refuse maintenant de démarrer et rappelle de lancer ce script.

## 4. Démarrer

```bash
cd /volume1/docker/beaudt-shop/docker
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

Vérification : `sudo docker compose --profile tools run --rm wpcli plugin list` doit montrer woocommerce, redis-cache et beaudt-core en « active », et `... wpcli redis status` doit afficher « Status: Connected ».

Les autres extensions (paiement, SMTP, SEO, sécurité) sont ajoutées en semaines 2 et 3, une par une.

## 5 bis. Réglages et premier test de la boutique

```bash
W="sudo docker compose --profile tools run --rm wpcli"
$W option update woocommerce_currency CHF
$W option update woocommerce_default_country CH:FR
$W option update woocommerce_price_num_decimals 2
$W rewrite structure '/%postname%/' && $W rewrite flush
```

Puis, dans l'admin (`http://<IP-du-NAS>:8088/wp-admin`) :

1. **WooCommerce > Réglages > Paiements > TWINT (manuel)** : activer, saisir le numéro TWINT et le nom affiché. La méthode reste cachée tant que le numéro est vide.
2. **Produits de démo** (facultatif) : `$W beaudt demo create` crée 3 collections et 4 produits factices « [DÉMO] » avec images, attributs et champs Beaud't. `$W beaudt demo delete` supprime tout ce qu'il a créé, et seulement ça. Relancer `create` ne crée rien en double.
   Sinon, **Produits > Ajouter** : un produit test, avec les attributs Forme, Longueur, Style et les champs du bloc Beaud't (délai, matériaux, kit, édition limitée).
3. **Commande test** depuis un autre navigateur, avec un compte client : la page de remerciement et l'email montrent le montant, le numéro TWINT et la référence `BDT-<n°>`. La commande est « En attente ».
4. **Mon compte > Mes tailles** : enregistrer des tailles (consentement obligatoire), puis les effacer.
5. **Commandes** : passer la commande test en « En fabrication », puis « Prête », puis « Expédiée ». Chaque passage envoie un email à la cliente et ajoute une note dans la commande.

Les emails ne partent vraiment qu'une fois le SMTP configuré (semaine 3). D'ici là, la note « Échec de l'envoi » dans la commande est normale.

## 5 ter. Vitrine Beaud't (pages, menu, réglages)

```bash
sudo docker compose --profile tools run --rm wpcli beaudt site setup
```

- Crée les pages en français (Accueil, Création sur mesure, Guide des tailles, À propos, Contact, Livraison et retours, CGV, Confidentialité, Mentions légales) et renomme les pages WooCommerce : `/boutique/`, `/panier/`, `/commande/`, `/mon-compte/`.
- Règle la boutique pour la Suisse (CHF, fuseau Europe/Zurich, adresses `/produit/…` et `/collection/…`, compte cliente en français).
- Met à la corbeille l'article « Bonjour tout le monde », la « Page d'exemple » et le commentaire d'exemple (récupérables).
- Sans risque à relancer : une page existante n'est jamais écrasée. `--reset-pages` réécrit seulement les pages créées par la commande.

Après chaque `git pull` qui touche au thème, vide le cache : `$W cache flush` (inutile en phase privée, où le cache des modèles est désactivé).

Les passages encadrés en jaune « À compléter » sont à remplacer avant l'ouverture (Pages > Modifier). L'en-tête, le pied de page et l'accueil viennent du thème, dans le dépôt.

### Pages légales

`$W beaudt site legal` publie les CGV, la confidentialité et la page Livraison et retours, ajoute la case CGV à la commande et coupe le suivi de provenance des commandes. Les autres pages ne changent pas. L'ancien texte reste dans les révisions de chaque page. Relancer la commande remplace les retouches faites sur ces trois pages dans l'admin.

### Taille d'ongles à la commande

La page de commande demande « Taille d'ongles » (obligatoire) : XS à L, taille de chaque doigt, « Je ne sais pas, contacte-moi », ou les tailles du compte si la cliente les a enregistrées. La réponse s'affiche dans la commande, ligne « Tailles d'ongles ». Fonctionne avec la page de commande en blocs, celle installée par défaut.

### Cadrage des photos de la boutique

Les vignettes montrent la photo dans un cadre 5:4. Une photo large est calée à droite automatiquement (les fleurs du support sont à gauche), les autres sont centrées. Pour changer une photo : Médias > la photo > « Cadrage en boutique ».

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
