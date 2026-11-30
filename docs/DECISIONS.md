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
