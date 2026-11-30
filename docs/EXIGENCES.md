# Traçabilité des exigences

Sources lues : README.md, md/00-demarche.md, md/sujet-3-covoiturage.md de l'archive officielle, conservée hors dépôt. Le tableau suit toutes les rubriques officielles ; état initial « prévu », remplacé par les preuves réelles après validation.

| ID | Exigence officielle | Implémentation prévue | Vérification prévue | Documentation |
|---|---|---|---|---|
| M1 | Sujet unique, Symfony 7.4, PHP ≥8.2, MySQL 8, ORM, migrations | Composer, entités, Docker | versions, schema:validate, migration | README, INSTALL |
| M2 | Dépôt public personnel dès le squelette, historique intact | main, SSH, commits réguliers | gh repo view, git log | README |
| M3 | Note conceptuelle exactement une page PDF | livrable final | pdfinfo | note PDF |
| M4 | Modèle et décisions datées dont cinq réponses | docs | revue croisée code/règles | MODELE, DECISIONS |
| M5 | Tests métier automatisés | PHPUnit et MySQL test | suite réelle, concurrence processus | TESTS |
| N1a | Villes, utilisateurs, véhicules, trajets, étapes, réservations | entités, FK, contraintes, index | schéma et fixtures | MODELE |
| N1b | Migrations et données réalistes | migrations, Doctrine Fixtures | base neuve | INSTALL |
| N1c | Back-office, opérations de base | administration sécurisée | accès et formulaires | README |
| N2a | Disponibilité par portion, réemploi, aucune surréservation simultanée | BookingService, verrou trajet | tests portions et transactions concurrentes | ARCHITECTURE |
| N2b | Annulations conducteur/passager distinctes | services, remboursement simulé | tests annulations et cycle | DECISIONS |
| N2c | Avis après trajet effectué | ReviewService | éligibilité, doublons, identité | DECISIONS |
| N3a | Compte à la fois conducteur/passager | Security, inscription | tests authentification et droits | README |
| N3b | Recherche départ, arrivée, date et réservation | pages publiques et réservation | parcours navigateur/HTTP | README |
| N3c | Espace conducteur, passagers, historique | tableau de bord | parcours conducteur | README |
| N3d | Profils, notes et avis | profil public | données affichées | README |
| N4 | Nominatim, OSRM, suggestion prix routier, carte, conditions | clients HTTP, cache, limite, Leaflet | mocks + smoke réseau réel | ARCHITECTURE |
| N5 | Docker complet, migrations, fixtures, INSTALL, machine propre | compose, entrypoint idempotent | volume neuf isolé | INSTALL, TESTS |
| AI | Archive de traces réelles + LISEZMOI + sanitation | export local ciblé | inspection et scan | archive hors dépôt |
| R | Email avant 02/12/2026 22h Maroc : URL, sujet, PDF, ZIP | brouillon sans envoi | checklist finale | LIVRAISON |

Les compléments demandés dans la mission (sécurité, accessibilité, pagination, paiements, documentation, tests détaillés) seront reliés aux preuves dans la matrice finale. Aucun niveau n'est déclaré acquis avant vérification.
