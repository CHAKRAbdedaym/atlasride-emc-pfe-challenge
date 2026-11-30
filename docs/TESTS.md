# Vérifications réelles — 30 novembre 2026

Les commandes ont été exécutées sur les bases MySQL dédiées. Aucun test séquentiel ni dépôt simulé n’est présenté comme une preuve de concurrence.

## Résultats

| Contrôle exécuté | Résultat observé |
|---|---|
| PHPUnit local avant les derniers scénarios de formulaire | 44 tests, 161 assertions, succès en 4 min 50,371 s |
| HTTP : géocodage, formulaires vides et contrôle des accès | 8 tests, 50 assertions, succès |
| CI complète sur runner GitHub neuf | 48 tests, 183 assertions, succès dans [46525926263](https://github.com/CHAKRAbdedaym/atlasride-emc-pfe-challenge/actions/runs/46525926263) |
| Test ciblé de concurrence renforcé avec observation SQL | 1 test, 14 assertions, succès en 7,089 s |
| PHPUnit dans l’image Docker avant renforcement du harnais | 44 tests, 161 assertions, succès en 4 min 17,630 s |
| Dernière suite Docker avec observation SQL | **48 tests, 183 assertions, succès en 4 min 08,062 s** |
| Chrome sur Apache/PHP Docker, géocodage réel activé | **2 scénarios réussis** en 1,1 min, aucune erreur de console ou pageerror |
| Composer strict et audit | Configuration et lock valides ; aucune vulnérabilité signalée |
| Symfony, YAML, Twig, Doctrine, formatage | Conteneur valide ; 16 YAML et 18 Twig valides ; mappings et schéma synchronisés ; formatage conforme |
| PDF conceptuel | **1 page A4**, contrôlée avec pdfinfo |

La suite contient 9 tests unitaires, 31 cas d’intégration et 8 tests fonctionnels HTTP. Le nombre d’assertions de la version renforcée augmente parce qu’elle vérifie aussi les identifiants de connexion et les requêtes SQL effectivement bloquées. Le passage Docker final utilise les tests du checkout montés en lecture seule et écrit son rapport JUnit dans un dossier de preuves ; les images ont ensuite été reconstruites avec les mêmes sources. Les rapports JUnit sont dans [evidence/](evidence/) ; seuls les chemins absolus y sont relativisés, sans modification des résultats.

## Preuve de concurrence

`BusinessTest::testGenuinelyCompetingMySqlTransactionsCannotOverbook` :

1. Le parent prend un verrou MySQL sur le trajet dans une transaction.
2. Deux processus PHP indépendants démarrent avec le même mode debug que le parent et signalent leur véritable identifiant de connexion.
3. Le parent vérifie que ces identifiants sont distincts et observe **les deux SELECT FOR UPDATE simultanément** dans `SHOW FULL PROCESSLIST`, sans libérer son verrou.
4. Après un délai contrôlé, il libère le verrou puis collecte les résultats et durées des workers : une réservation confirmée, un refus pour capacité insuffisante, une seule place vendue sur la portion.
5. En cas d’échec du test, les processus et transactions sont nettoyés.

La barrière de démarrage est bornée à 60 secondes pour ce poste soumis à une forte latence disque ; l’observation SQL est bornée à 30 secondes. Il n’est pas nécessaire d’accorder PROCESS : les connexions utilisent le même compte MySQL. Ce test ne constitue pas un benchmark ni une exploration exhaustive de tous les ordonnancements possibles.

## Couverture métier et HTTP

- Segments semi-ouverts, réemploi, portions adjacentes/chevauchantes, minimum de capacité, plusieurs places, prix en centimes, insuffisance et annulation.
- Ordre et appartenance des étapes, quantités invalides, auto-réservation, trajets fermés/départ passé, modification d’un trajet réservé et d’un véhicule utilisé.
- Annulations conducteur/passager, identité de l’acteur, délai d’embarquement/départ, double annulation, paiement/remboursement atomiques et clôture après arrivée.
- Avis bilatéraux après clôture, participants autorisés, réservation annulée, doublons, notes hors bornes et saisies vides.
- Inscription et hash, connexion réelle, refus d’accès à un autre objet, rôle administrateur et six listes, CSRF invalide, profil, réservation et annulation HTTP.
- Budget sans villes comparé au prix réellement affiché ; géocodage explicite prérempli, sans création automatique ni validation prématurée des coordonnées.

Les fixtures de chaque test sont indépendantes. Le setup vérifie le suffixe `_test` avant purge ; l’intégration vérifie aussi le moteur MySQL. La démonstration de l’application n’est pas utilisée comme base de test.

## API : simulation et réseau distingués

`RoutePlannerTest` utilise des réponses HttpClient simulées : route valide, cache, HTTP 503, JSON malformé, géocodage valide et coordonnées hors Maroc.

Le smoke **réseau réel** `app:api-smoke` a obtenu : Nominatim Agadir `(30.4205162, -9.5838532)` ; OSRM Agadir–Marrakech **251 490 m**, **11 005 s**, **3 622 points** de géométrie. Le scénario Chrome déployé a aussi utilisé le géocodage explicite et le calcul de suggestion multi-étapes. Les échecs de service produisent une estimation signalée ou autorisent la saisie manuelle ; aucune estimation n’est déclarée routière.

## Déploiement réellement vérifié

Projet isolé **atlasride-clean**, port MySQL **33080**, application **8081**, volumes `atlasride-clean_database` et `atlasride-clean_runtime` créés neufs. Les images proviennent du Dockerfile multi-stage du projet. Les deux migrations ont été exécutées (**31 requêtes SQL**), puis `app:seed` a créé exactement :

| Membres | Villes | Trajets | Réservations | Avis |
|---:|---:|---:|---:|---:|
| 5 | 9 | 9 | 2 | 1 |

L’application a répondu `{"status":"ok"}` et ses services étaient healthy. Après redémarrage du conteneur applicatif, les cinq nombres sont restés identiques ; la comparaison des empreintes du secret runtime a réussi. Le journal indiquait qu’aucune donnée existante n’avait été modifiée. Les parcours navigateur créent ensuite leurs propres données uniquement dans cette démonstration jetable. La démonstration principale sur **8080** a été remise aux fixtures initiales et n’est pas purgée au redémarrage.

Le moteur Docker et les images de base étaient ceux du poste de travail : **aucune machine physique indépendante n’est revendiquée**. Le runner CI fournit, séparément, un environnement Linux et un service MySQL neufs pour les tests. Sur le poste observé, le disque presque plein a fortement ralenti initialisation MySQL, DDL et construction ; ce n’est pas une mesure de performance de production.

## Navigateur et captures

Deux scénarios Chrome : runtime déployé, pages publiques, carte, connexion/déconnexion, géocodage réel explicite, puis véhicule, trois étapes, suggestion, réservation de deux places sur une portion, confirmation, remboursement, passagers, annulation conducteur, ville administrée et navigation mobile. Largeur mobile **390 px**, sans débordement horizontal. Console finale `[]` ; captures réelles dans `docs/screenshots/`, inspectées visuellement.

Le délai d’attente des assertions navigateur a été porté de 5 à 20 secondes après une navigation qui dépassait 5 secondes sur ce disque alors que la création avait réussi. Aucun retry automatique ne masque les échecs. Safari, Firefox, lecteurs d’écran, charge élevée et audit de sécurité indépendant n’ont pas été testés.

## Erreurs détectées et corrigées

Les traces conservent les échecs, dont : override PostgreSQL de recette, healthcheck MySQL trop précoce, métadonnées Debian datées dans le futur, métadonnées Composer absentes, premier PDF de deux pages, helper de trajet fermé qui changeait de cible, contrôle de formatage CI, relance locale interrompue par un redémarrage de base et géocodage qui renvoyait un 422 prématuré.

La première suite Docker de 48 tests a échoué sur la préparation d’un worker en 15 secondes. Le mode debug forcé du worker a été aligné sur le parent et le harnais renforcé. Le premier essai d’observation SQL utilisait une liste tronquée à 100 caractères ; `SHOW FULL PROCESSLIST` a corrigé cette erreur. Ces essais ne sont pas qualifiés de réussites.

## Scan des secrets

Le scan ciblé des objets Git vérifie clés privées, formats de tokens usuels et secrets Symfony hexadécimaux. Il a trouvé une valeur de développement générée dans `.env.dev` au premier commit : retirée de la configuration actuelle, secret local renouvelé, runtime Docker indépendant. L’historique demeure intact et l’empreinte exacte de la valeur retirée est documentée. Elle n’est tolérée que dans les objets historiques, jamais dans HEAD. Aucun secret de production ni clé d’API externe n’a été utilisé.

Le ZIP IA est exporté hors dépôt, anonymisé et scanné séparément. Ces vérifications ciblées ne remplacent pas un audit universel indépendant.
