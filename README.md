# AtlasRide

**La route se partage.** Plateforme de covoiturage régional au Maroc, réalisée par Chakra Abdedaym pour le **PFE Challenge EMC 2026 — Sujet 3**.

[![Vérification](https://github.com/CHAKRAbdedaym/atlasride-emc-pfe-challenge/actions/workflows/quality.yml/badge.svg)](https://github.com/CHAKRAbdedaym/atlasride-emc-pfe-challenge/actions)

![Accueil réel AtlasRide](docs/screenshots/accueil-desktop.png)

## Lancer l’application

```sh
docker compose up --build
```

Ouvrir **http://localhost:8080** lorsque les services sont `healthy`. Migrations et démonstration sont initialisées automatiquement, sans purge au redémarrage. Voir [INSTALL.md](INSTALL.md) pour le clone, la configuration, les tests et le dépannage.

Comptes fictifs : `driver@atlasride.example`, `passenger@atlasride.example`, `admin@atlasride.example`. Mot de passe de démonstration commun : `AtlasRide-Demo-2026!`. Chaque membre peut être conducteur et passager.

## Fonctionnalités

- Inscription, connexion avec CSRF et limitation des tentatives, déconnexion, profil public et édition du nom.
- Recherche par départ, arrivée, date locale et budget, avec pagination ; réservation complète ou partielle de plusieurs places.
- Disponibilité par segment, réemploi des places et verrou MySQL contre les réservations concurrentes.
- Paiement immédiat simulé, confirmation, annulation et remboursement simulé ; aucune donnée bancaire.
- Conducteur : véhicules, publication et modification de trajets à 2–8 étapes, horaires et prix par segment, suggestion routière, passagers et historique.
- Annulation conducteur avant départ, annulation passager avant embarquement, clôture après arrivée ; structure figée après réservation.
- Avis bilatéraux après voyage terminé, liés à une réservation, uniques par auteur et interaction.
- Administration protégée : membres et rôles, villes, véhicules, trajets, réservations, modération des avis et statistiques issues des données réelles. Les suppressions qui casseraient l’historique sont refusées.
- Nominatim sur recherche explicite de ville, OSRM multi-étapes, cache et limite de trafic, Leaflet/OpenStreetMap ; repli signalé si les services sont indisponibles.
- Interface française responsive, montants MAD en centimes, affichage Africa/Casablanca, formulaires accessibles, confirmations et retours d’erreurs.

## Stack et architecture

Symfony **7.4**, PHP **8.3** (minimum 8.2), MySQL **8.0**, Doctrine ORM, Migrations et Fixtures, Security, Validator, PHPUnit 11. Twig, Tailwind CSS 4, Stimulus, Leaflet ; compilation locale avec esbuild. Docker multi-stage, Apache et volume MySQL persistant.

Monolithe modulaire : contrôleurs HTTP et formulaires → services métier → ORM/MySQL. `TripTransaction` sérialise les écritures d’un trajet par `SELECT … FOR UPDATE`. Les prix sont figés dans les réservations ; la disponibilité se déduit des portions confirmées. Les services externes restent hors des transactions métier.

## Vérifier

```sh
docker compose --profile test run --build --rm test
```

En local avec Composer : `php bin/phpunit`. Pour le navigateur : `npm ci` puis `BASE_URL=http://127.0.0.1:8080 npm run test:e2e` (Chrome installé). Le test de concurrence emploie deux véritables processus PHP, deux connexions MySQL et des transactions réellement concurrentes. Les API sont testées par réponses HTTP simulées et par un smoke réseau distinct. **Résultats vérifiés : 48 tests PHPUnit et 183 assertions réussis dans Docker et en CI ; deux scénarios Chrome réussis sur Docker, console vide.** Les résultats exacts et le protocole de base neuve figurent dans [docs/TESTS.md](docs/TESTS.md).

## Niveaux et limites

Les cinq niveaux sont implémentés : modèle/back-office ; règles/transactions/tests ; produit complet ; APIs/cartographie ; Docker/documentation. Leur validation détaillée et les limites sont consignées dans la [matrice de couverture](docs/EXIGENCES.md), sans assimiler une fonctionnalité implémentée à une validation indépendante.

Limites : démonstration locale, paiements simulés, pas de vérification d’email ni de récupération de mot de passe, pas de messagerie/notifications. Le transport est figé après toute réservation, même annulée, pour privilégier l’intégrité. Les véhicules et villes utilisés ne sont pas modifiables. Le limiteur API filesystem est prévu pour une seule instance applicative. Les API et tuiles publiques n’offrent pas de garantie de disponibilité. Un secret de développement généré au premier commit a été retiré de la configuration ; sa présence historique est documentée dans [DECISIONS](docs/DECISIONS.md), sans réécriture Git. Aucun secret de production n’a été utilisé. Les données de fixtures ne prétendent pas contenir des distances routières vérifiées. L’administration crée les comptes par le parcours d’inscription et les trajets par le parcours conducteur, plutôt que de contourner les services métier. La sélection d’un compte doit être sécurisée avant un hébergement réel ; voir INSTALL.

## Documentation et livraison

- [Modèle ER et contraintes](docs/MODELE.md)
- [Décisions datées et cinq questions officielles](docs/DECISIONS.md)
- [Architecture, cycles et concurrence](docs/ARCHITECTURE.md)
- [Traçabilité des exigences](docs/EXIGENCES.md)
- [Résultats des tests](docs/TESTS.md)
- [Guide d’entretien technique](docs/ENTRETIEN.md)
- [Livraison, auto-évaluation et brouillon d’email](docs/LIVRAISON.md)
- [Note conceptuelle d’une page](docs/Note_Conceptuelle_Chakra_Abdedaym.pdf)

L’IA (Codex) a contribué à l’analyse, au code, aux tests et à la documentation. Son apport est décrit sans attribution fictive de relecture humaine. Les traces réelles sont exportées et anonymisées **hors dépôt public**, dans l’archive de remise `traces-ia-atlasride.zip`. Les documents officiels et communications de recrutement ne sont pas publiés dans ce dépôt.

## Aperçus réels

| Réservation | Administration |
|---|---|
| ![Réservation](docs/screenshots/reservation-desktop.png) | ![Administration](docs/screenshots/administration-desktop.png) |

[Accueil mobile](docs/screenshots/accueil-mobile.png) · [Carte et trajet](docs/screenshots/trajet-desktop.png) · [Espace membre](docs/screenshots/espace-desktop.png)
