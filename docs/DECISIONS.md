# Décisions — AtlasRide

## 2026-11-30 — cadrage avant implémentation

Monolithe Symfony 7.4 / Twig : un seul déploiement, services métier transactionnels, Doctrine ORM et MySQL 8. Une personne dispose des deux usages conducteur/passager ; seul ROLE_ADMIN ouvre la modération.

1. **Une place libérée peut-elle être revendue ?** Oui. Une réservation couvre les segments semi-ouverts [départ, arrivée[. Deux portions adjacentes ne se chevauchent pas.
2. **Prix d'une portion ?** Chaque segment possède un prix entier en centimes MAD. Le total est la somme des segments, multipliée par la quantité ; le prix est figé dans la réservation. La suggestion est 0,45 MAD/km routier, arrondie au centime. En absence de résultat routier, une estimation géographique est identifiée comme telle.
3. **Modification après réservation ?** Dès qu'une réservation existe, arrêts, horaires, véhicule, capacité et prix sont figés, même après annulation d'une réservation. Le conducteur peut annuler le trajet avant son départ, avec remboursement intégral simulé. Pas de suppression physique d'un trajet réservé.
4. **Plusieurs places ?** Oui, de 1 à la capacité du véhicule et selon le minimum disponible sur tous les segments demandés. Interdiction de réserver son propre trajet.
5. **Qui note qui, quand ?** Le passager et le conducteur peuvent se noter mutuellement après clôture du trajet et de la réservation confirmée. Un avis par auteur et réservation ; aucune auto-évaluation ni avis sur réservation annulée.

Annulation passager : autorisée avant l'horaire de son embarquement ; remboursement intégral simulé. Annulation conducteur : avant le départ initial uniquement, toutes les réservations confirmées et paiements associés sont annulés/remboursés. Clôture conducteur : après l'arrivée finale prévue. Les opérations capacité, annulation, modification, clôture et avis prennent le même verrou pessimiste du trajet dans une transaction ; lecture des réservations après acquisition du verrou. Le paiement n'attend aucun prestataire externe.

Aucune motivation personnelle du candidat n'est présumée. Les identités et données de démonstration sont fictives. Les documents officiels restent hors dépôt. L'identité SSH et API GitHub concorde avec CHAKRAbdedaym ; attribution via l'adresse noreply dérivée de l'identifiant de compte renvoyé par GitHub.

Alternatives écartées : SQLite (ne reproduit pas les verrous MySQL), compteur global de places (incorrect pour les portions), microservices (complexité sans bénéfice), paiement réel (hors périmètre).

## 2026-11-30 — vérification et durcissement

La première initialisation Compose a révélé un override PostgreSQL ajouté par une recette Doctrine : retiré avant utilisation. Le premier healthcheck MySQL par socket considérait le serveur temporaire d'initialisation comme prêt : remplacé par une requête authentifiée TCP. Le disque local presque plein rend les DDL particulièrement lentes ; ne pas confondre cette lenteur avec un verrou bloqué.

Les premiers parcours Chrome ont passé la création à trois étapes, réservation partielle de plusieurs places, annulation/remboursement, listes conducteur, administration et navigation mobile. Les captures sont des écrans réellement servis. La relecture a conduit à convertir explicitement les dates des fixtures vers UTC et à verrouiller aussi le véhicule lors de la publication/modification. Ordre des verrous : véhicule puis trajet ; édition/suppression d'un véhicule utilisé interdite. Aucun appel OSRM n'est effectué sous verrou SQL.

Ajout de CHECK MySQL pour capacités, quantités, montants, statuts, notes et interdiction d'auto-évaluation. Les invariants entre plusieurs lignes restent dans les services sous verrou.

Le miroir Debian a servi des métadonnées signées environ 20 minutes dans le futur par rapport à l'horloge locale ; l'image initiale acceptait des index antérieurs avec avertissement. Choix d'un snapshot Debian signé daté du 29/11/2026 pour la reproductibilité. La vérification cryptographique reste active ; seule l'expiration temporelle du snapshot figé est désactivée. Un déploiement réel devra actualiser cette date et les images. Composer est téléchargé dans sa version 2.8.12 et vérifié par SHA-256, pour éviter une couche d'image additionnelle bloquée au téléchargement.

## 2026-11-30 — vérification des scénarios négatifs

Deux nouveaux tests « trajet fermé » ont révélé une erreur du helper de test : après fermeture du trajet cible, il recherchait à nouveau le premier trajet publié et réservait donc un autre trajet. La correction transmet explicitement l'identifiant du trajet fermé au service. Le résultat de cette première suite élargie n'est pas présenté comme une réussite ; les tests sont relancés après correction.

La validation Composer stricte a détecté l'absence de nom/description du projet et un lock désynchronisé après leur ajout : métadonnées ajoutées, lock actualisé sans mise à niveau arbitraire. Le premier PDF débordait sur une deuxième page : composition revue et contrôle `pdfinfo` jusqu'à obtenir exactement une page.
