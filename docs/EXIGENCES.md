# Traçabilité — exigences et preuves

Sources officielles lues avant le code : README.md, md/00-demarche.md, md/sujet-3-covoiturage.md de l’archive conservée hors dépôt. La matrice distingue implémentation et preuve. Les résultats d’exécution sont détaillés dans [TESTS.md](TESTS.md). Les compléments de la mission utilisateur sont inclus.

| ID | Exigence | Réalisation | Preuve / tests | Documentation |
|---|---|---|---|---|
| M1 | Un sujet, Symfony 7.4, PHP ≥8.2, MySQL 8, ORM, migrations | Composer, entités, Docker | versions, schéma, migrations | README, INSTALL |
| M2 | Dépôt public personnel dès le squelette et historique intact | main, remote SSH, auteur local vérifié | premier commit 0f6a18f ; git log ; gh repo view | README, LIVRAISON |
| M3 | Note conceptuelle d’exactement une page PDF | PDF + source HTML | pdfinfo : 1 page A4 ; motivation personnelle signalée à valider | Note_Conceptuelle_Chakra_Abdedaym.pdf |
| M4 | Modèle et décisions datées, cinq réponses justifiées | ER Mermaid et journal | revue croisée services/tests | MODELE, DECISIONS |
| M5 | Tests automatisés | PHPUnit sur MySQL dédié, Chrome | suites exécutées, résultats réels | TESTS |
| N1a | Villes, conducteurs, véhicules, trajets à étapes et réservations | 8 entités, FK, index, unicités, CHECK | schema:validate, migrations réelles | MODELE |
| N1b | Données réalistes de démonstration | AppFixtures : 9 villes, 5 membres, 3 véhicules, 9 trajets, 2 réservations et 1 avis initiaux | app:seed et tests avec purge `_test` | INSTALL |
| N1c | Back-office et opérations de base | AdminController, filtres, pagination ; formulaires conducteur et inscription réutilisés | tests HTTP des six listes, parcours admin Chrome | README |
| N2a | Capacité correcte par portion | SeatAvailability, intervalle semi-ouvert | SeatAvailabilityTest, BusinessTest | ARCHITECTURE |
| N2b | Place réutilisable après étape | boucle sur segments [départ, arrivée[ | tests adjacence, chevauchement et réemploi | DECISIONS question 1 |
| N2c | Aucune surréservation même simultanée | TripTransaction et SELECT FOR UPDATE | deux workers indépendants en concurrence réelle | TESTS, séquence ARCHITECTURE |
| N2d | Annulations conducteur/passager distinctes | BookingService et TripService, remboursement atomique | tests conducteur, passager, identité, embarquement | DECISIONS |
| N2e | Avis après trajet effectué | ReviewService, contrainte d’unicité | tests statut, participants, doublon, note | DECISIONS question 5 |
| N3a | Comptes, même personne conducteur/passager | Security, User sans séparation de rôles métier | inscription, connexion, hash, profil | README |
| N3b | Recherche départ/arrivée/date puis réservation | TripRepository, formulaires et détail | HTTP et Chrome avec portion + plusieurs places | README |
| N3c | Espace conducteur, passagers, historique | Dashboard et DriverController | Chrome publication 3 étapes, listes et annulation | captures réelles |
| N3d | Profils, notes et avis | profil public, avis avec réservation | tests éligibilité et pages | README |
| N4a | Nominatim | recherche de ville explicite en administration | mocks, cache, réponse réelle Agadir | ARCHITECTURE, TESTS |
| N4b | OSRM, distance routière, prix suggéré et carte | RoutePlanner multi-étapes, Leaflet | mocks, smoke réseau, bouton réel Chrome | ARCHITECTURE |
| N4c | Conditions des services gratuits | identification, limite 1,1 s, cache, attribution, pas d’autocomplete | lecture des politiques, tests de repli/cache | ARCHITECTURE |
| N5a | Docker complet, commande unique | PHP/Apache, MySQL, frontend multi-stage | construction et démarrage, protocole volume neuf | INSTALL, TESTS |
| N5b | Migrations et démonstration, persistance | entrypoint, app:seed non destructif | base neuve 5/9/9/2/1, nombres inchangés et secret stable après redémarrage | INSTALL, TESTS |
| N5c | Installation sur machine propre | projet/volumes Docker neufs isolés sur ce poste | protocole consigné ; aucune machine indépendante revendiquée | TESTS |
| Q1 | Place revendue après étape ? | Oui, capacité par segment | tests réemploi | DECISIONS |
| Q2 | Prix d’une portion ? | somme des segments × quantité, centimes figés | tests prix et confirmation | DECISIONS |
| Q3 | Changement après réservation ? | structure figée, annulation explicite | test édition refusée | DECISIONS |
| Q4 | Plusieurs places ? | oui selon minimum disponible | tests quantité/capacité et Chrome | DECISIONS |
| Q5 | Qui note qui et quand ? | conducteur ↔ passager après clôture, une fois | tests bilatéraux, outsider, doublons | DECISIONS |
| AI | Traces IA réelles, esprit critique, LISEZMOI, ZIP sans secrets | export filtré de cette session, hors dépôt | inspection, anonymisation et scan | archive et manifeste |
| R | Remise avant 02/12/2026 22h Maroc : URL, sujet, PDF, ZIP | brouillon d’email et checklist | à envoyer personnellement ; aucun envoi automatique | LIVRAISON |

## Compléments de la mission

| Exigence | Implémentation / contrôle |
|---|---|
| Symfony Validator, Fixtures, PHPUnit, Security | dépendances Composer et usages dans formulaires, fixtures et tests |
| Transactions réelles, même stratégie pour opérations de capacité | parent trajet verrouillé ; véhicule puis trajet pour publication/édition ; annulations/clôture sous verrou |
| Étapes valides, ordre, quantités, départ passé, statuts fermés | contrôles serveur dans BookingService ; scénarios négatifs BusinessTest |
| Conducteur ne peut invalider une réservation | TripService::edit refuse tout trajet ayant une réservation ; véhicule utilisé figé |
| Paiements uniquement simulés et refunds cohérents | Payment unique, état paid → refunded ; services transactionnels |
| Administration sécurisée, autorisation des objets | access_control ROLE_ADMIN et vérification identité conducteur/passager/propriétaire ; tests 403 |
| CSRF, XSS, injection SQL et hash sécurisé | formulaires Symfony et tokens manuels vérifiés, échappement Twig, paramètres Doctrine, hasher auto ; HTTP teste token invalide |
| Pas de secret de production ni d’identité IA dans les commits | valeurs locales documentées, .env.local ignoré, secret runtime généré ; scan Git et contrôle attribution |
| Français, MAD, heure du Maroc, naming anglais | templates français, montants entiers, Twig Africa/Casablanca et conversion UTC explicite |
| Formulaires accessibles, feedback, états vides, confirmations | labels, focus, aria, messages, dialogues, chargement de calcul ; contrôle Chrome |
| Responsive, navigation mobile, captures réelles | mise en page 390 px contrôlée sans débordement ; docs/screenshots |
| Statistiques réelles et aucun bouton factice | requêtes ORM/SQL ; boutons soumis à routes/actions effectives |
| Dépendances et configuration valides | Composer strict/audit, lint conteneur/YAML/Twig, schéma et formatage |
| Parcours complets et console | scénario Chrome conducteur/passager/admin, console collectée vide |
| API mockées + réseau réel et panne tolérée | RoutePlannerTest et app:api-smoke ; source estimate visible |
| Docker santé et données persistantes | healthcheck TCP authentifié et HTTP, dépendance db healthy, volumes, seed idempotent |
| Doc exacte et limites, auto-évaluation et entretien | README, TESTS, INSTALL, LIVRAISON, ENTRETIEN ; pas d’audit indépendant prétendu |

Le déploiement a été vérifié sur volumes neufs isolés du poste et sur un runner CI neuf pour les tests. La réserve sur la machine physique indépendante est explicite ; les résultats détaillés et échecs corrigés figurent dans TESTS.md.
