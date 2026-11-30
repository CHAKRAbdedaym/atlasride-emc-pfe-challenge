# Vérifications réelles — 30 novembre 2026

Les tests utilisent MySQL 8.0.46, PHP 8.3 et PHPUnit 11.5.58. La base `_test` est distincte de la démonstration ; le setup d'intégration vérifie le moteur MySQL et le suffixe avant purge. Les résultats finaux seront inscrits après la dernière exécution.

## Preuves déjà obtenues

- Première suite unitaire de capacité : **4 tests, 7 assertions**, succès.
- Première suite d'intégration métier : **18 tests, 73 assertions**, succès, dont concurrence réelle.
- Suite unitaire API + fonctionnelle HTTP : **13 tests, 48 assertions**, succès. Les 403 journalisés correspondent à des refus attendus contrôlés par assertions.
- Parcours Chrome initial : **1 scénario réussi** (20,3 s), conducteur, passager, administrateur et mobile.
- Parcours Chrome étendu avec calcul de suggestion et contrôle de console : **1 scénario réussi** (57,1 s), console `[]`, aucune erreur JavaScript non interceptée.
- API réseau réelle : Nominatim Agadir `(30.4205162, -9.5838532)` ; OSRM Agadir–Marrakech **251 490 m**, **11 005 s**, **3 622 points** de géométrie. Appel explicite `app:api-smoke`, distinct des réponses HTTP simulées des tests unitaires.
- Doctrine : mappings corrects et schéma synchronisé après migration initiale ; migrations exécutées sur les bases de démonstration et de test.
- Configuration Composer valide en mode strict après correction des métadonnées et du lock ; audit sans vulnérabilité signalée ; 16 fichiers YAML et 18 templates Twig valides ; conteneur DI valide.
- PDF : exactement **1 page A4** après correction d'un débordement initial.

## Ce que prouve le test de concurrence

`BusinessTest::testGenuinelyCompetingMySqlTransactionsCannotOverbook` démarre deux processus PHP indépendants. Chaque processus ouvre son propre kernel et sa connexion MySQL. Le parent verrouille le trajet avant leur démarrage ; les deux workers signalent leur disponibilité puis tentent une réservation qui attend ce verrou. Le parent vérifie qu'ils restent actifs, libère son verrou puis collecte les résultats et les durées : un succès, un refus de capacité, une seule place vendue. Il ne s'agit ni d'une séquence de requêtes ni d'un dépôt simulé.

Cette preuve porte sur deux réservations concurrentes du même trajet ; elle ne constitue pas un benchmark de charge ni une exploration exhaustive de tous les ordonnancements possibles. Toutes les mutations de capacité utilisent néanmoins le même verrou parent.

## Couverture

Tests unitaires : portions semi-ouvertes, réemploi, chevauchement, minimum de capacité, quantités multiples, prix en centimes, annulation, portion invalide ; API OSRM valide/malformée/indisponible, cache, géocodage valide/hors Maroc.

Intégration : réservation et paiement atomiques, insuffisance, quantité invalide, ordre et appartenance des étapes, auto-réservation, annulations conducteur/passager, identité de l'acteur, structure figée, fermeture/départ, clôture prématurée, avis avant/après clôture, participants, doublons, annulations et notes invalides, concurrence MySQL réelle.

Fonctionnel HTTP : pages publiques, recherche et budget, inscription et hash du mot de passe, connexion réelle, objets privés, rôle administrateur, six listes d'administration, formulaire CSRF, réservation, annulation et édition du profil.

Chrome : formulaires et JavaScript réels, trois étapes dynamiques, suggestion de prix, carte Leaflet, quantité et prix de portion, confirmation, remboursement, passagers, annulation conducteur, ville administrée, responsive à 390 px sans débordement, navigation mobile et captures.

## Protocole Docker neuf

Projet Compose isolé `atlasride-clean`, ports MySQL 33080 et application 8081, volumes `atlasride-clean_database` et `atlasride-clean_runtime` nouvellement créés. Images construites localement à partir du Dockerfile multi-stage. Ce test ne revendique **pas** une machine physique indépendante : le moteur Docker et ses images de base sont ceux du poste de travail. Le volume de base, le réseau et le runtime sont indépendants de l'environnement de développement.

Les résultats de démarrage, migrations, fixtures et conservation au redémarrage sont complétés ci-dessous après observation. Les avertissements et échecs initiaux restent visibles dans les traces, dont configuration de recette PostgreSQL, healthcheck trop précoce, métadonnées Debian dans le futur et helper de test erroné.

## Retours de vérification supplémentaires

La première suite élargie locale a exécuté 41 tests avec 151 assertions et deux échecs dans les nouveaux scénarios de trajet fermé. Le helper sélectionnait un autre trajet après fermeture du premier ; l'identifiant explicite corrige le scénario. La première exécution GitHub Actions a ensuite réussi **41 tests / 151 assertions**, mais son job a échoué au contrôle de formatage (cinq fichiers). Ces écarts ont été corrigés en exécution séquentielle sans cache ; ce premier pipeline n'est pas présenté comme entièrement vert.
