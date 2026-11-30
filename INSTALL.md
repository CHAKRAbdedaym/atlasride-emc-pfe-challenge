# Installation AtlasRide

## Démarrage recommandé

Prérequis : Docker Engine/Desktop et Compose v2, Git, accès Internet pour construire les images et consulter les cartes. Prévoir environ 3 Go d'espace libre supplémentaire et 2 Go de RAM disponibles. Aucun PHP, Node ou MySQL local n'est nécessaire avec Docker.

```sh
git clone git@github.com:CHAKRAbdedaym/atlasride-emc-pfe-challenge.git
cd atlasride-emc-pfe-challenge
docker compose up --build
```

Application : **http://localhost:8080**. Santé : http://localhost:8080/health. Le premier démarrage peut prendre plusieurs minutes : MySQL initialise son volume, puis les migrations et les données fictives sont chargées automatiquement. Consulter `docker compose ps` et attendre `healthy` pour les deux services. Aucun formulaire ne requiert de coordonnées bancaires.

Les volumes `database` et `runtime` persistent. `app:seed` initialise seulement une base vide et ne purge jamais les données existantes. Le secret de session est généré aléatoirement dans le volume runtime au premier lancement si APP_SECRET est absent ; il reste stable au redémarrage. Une mise à jour applique seulement les nouvelles migrations.

## Comptes de démonstration

Mot de passe local commun : **AtlasRide-Demo-2026!**

| Email fictif | Usage |
|---|---|
| admin@atlasride.example | Administration et tous les usages membre |
| driver@atlasride.example | Yassine, conducteur avec véhicule et trajets |
| passenger@atlasride.example | Salma, réservations à venir et passée |
| amina@atlasride.example | Amina, conductrice |
| mehdi@atlasride.example | Mehdi, conducteur |

Toute personne inscrite peut conduire et voyager. Les trajets de démonstration sont relatifs au jour de leur première initialisation, en heure du Maroc. Si la base a vieilli, créer de nouveaux trajets depuis l'espace conducteur. Le chargement destructif de fixtures est réservé à une base de démonstration jetable, jamais à une base contenant des données à conserver.

## Configuration

Les valeurs par défaut de `.env` et Compose sont exclusivement destinées à la démonstration locale. Les paramètres sont décrits dans `.env.example`. Pour les remplacer, copier les paramètres nécessaires dans `.env.local` (Symfony hors Docker), ou utiliser un fichier `.env.docker` non versionné :

```sh
docker compose --env-file .env.docker up --build
```

Variables Compose : APP_PORT, DB_PORT, DB_PASSWORD, APP_SECRET, DEMO_PASSWORD, NOMINATIM_URL, OSRM_URL. Les caractères spéciaux du mot de passe MySQL doivent être encodés dans une DATABASE_URL ; privilégier un secret aléatoire alphanumérique. Les variables DEMO_PASSWORD et DB_PASSWORD ne modifient pas les comptes d'un volume déjà initialisé. MySQL n'est exposé que sur l'interface locale, par défaut au port 33079.

Pour héberger réellement : configurer TLS et un nom d'hôte, fournir des secrets propres, désactiver/retirer les comptes de démonstration, sauvegarder MySQL, actualiser les images et le snapshot Debian figé dans Dockerfile. Ce dépôt fournit une application orientée production et un déploiement local reproductible ; aucun hébergement public ni audit de sécurité indépendant n'est revendiqué.

## Tests

La base `atlasride_test`, distincte des données de démonstration, est créée au premier démarrage MySQL. Les tests purgent **uniquement cette base de test**.

```sh
docker compose --profile test run --build --rm test
```

Cette image de test ajoute les dépendances de développement, applique les migrations dans la base suffixée `_test`, puis exécute PHPUnit, y compris les processus concurrents.

Pour les parcours Chrome, installer Node 20+ et Chrome, démarrer l'application, puis :

```sh
npm ci
BASE_URL=http://127.0.0.1:8080 npm run test:e2e
```

Le parcours navigateur crée des données de démonstration dans l'application ciblée ; utilisez un environnement jetable. CHROME_PATH permet de préciser le chemin de Chrome. Les captures réelles sont écrites dans `docs/screenshots/`.

## Développement sans conteneur applicatif

PHP ≥8.2 avec pdo_mysql, intl, mbstring, xml, zip, Composer et Node 20+ :

```sh
docker compose up -d db
composer install
cp .env.example .env.local
# Définir APP_SECRET dans .env.local (valeur aléatoire locale).
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:seed
npm ci && npm run build
php -S 127.0.0.1:8000 -t public
```

Tests locaux : `APP_ENV=test php bin/console doctrine:migrations:migrate --no-interaction`, puis `php bin/phpunit`. Le test MySQL concurrent requiert `proc_open` et ne s'exécute pas sur SQLite. Formatage : `vendor/bin/php-cs-fixer fix --dry-run --diff`. Vérifications : `composer validate --strict`, `composer audit`, `php bin/console lint:container`, `php bin/console lint:twig templates`, `php bin/console doctrine:schema:validate`.

Test réseau explicite : `docker compose exec app php bin/console app:api-smoke`. Ne pas l'exécuter en boucle : il utilise les services gratuits avec cache et limite. Sans réseau, les fonctionnalités métier restent disponibles et la carte affiche une liaison indicative.

## Dépannage

- **Ports occupés** : APP_PORT=8082 DB_PORT=33081 `docker compose up --build` (variables placées avant la commande dans un shell Unix).
- **Démarrage long** : consulter `docker compose logs app` et `docker compose ps`. Un disque saturé ralentit fortement les migrations MySQL ; libérer de l'espace dans ses propres fichiers sans supprimer arbitrairement d'autres projets Docker.
- **Erreur de connexion MySQL** : attendre le healthcheck TCP ; vérifier DB_PASSWORD, l'état du volume et l'absence de port en conflit. Changer le mot de passe dans l'environnement ne change pas un utilisateur existant.
- **API indisponible** : le calcul revient à une estimation signalée. Le géocodage permet une saisie manuelle. Aucun appel automatique de Nominatim à la frappe.
- **CSRF expiré** : recharger le formulaire, vérifier que le secret est stable et que les cookies sont autorisés.
- **Migrations** : `docker compose exec app php bin/console doctrine:migrations:status`. Les migrations MySQL DDL ne sont pas transactionnelles ; inspecter une migration interrompue avant de la relancer.
- **Arrêter sans perdre de données** : `docker compose down`. `down -v` supprime définitivement les volumes du projet ; ne l'utiliser que sur un environnement jetable identifié.

Le protocole et les résultats de validation avec volume neuf sont consignés dans [docs/TESTS.md](docs/TESTS.md).
