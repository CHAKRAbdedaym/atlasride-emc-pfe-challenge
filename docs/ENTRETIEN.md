# Préparer l’échange technique (20–30 minutes)

## Démonstration en 7 minutes

1. Accueil, recherche Agadir → Marrakech, détail et disponibilité par étape.
2. Connexion Salma : réserver une portion, deux places ; montrer le montant et le paiement simulé. Annuler, vérifier la libération.
3. Connexion Yassine : tableau conducteur, liste des passagers et étapes ; proposer un trajet depuis un véhicule, calculer la suggestion et ajuster le prix.
4. Montrer le trajet terminé et les avis, puis le back-office avec un compte administrateur.
5. Montrer les tests, le diagramme ER, le journal Git et le lancement Docker.

## Expliquer le modèle

Trip porte le conducteur, le véhicule et la capacité ; TripStop porte la position, l’heure et le prix jusqu’à l’étape suivante. Booking relie deux étapes du même trajet à un passager et une quantité. Payment est une simulation unique par réservation. Review est attaché à cette interaction, avec auteur et destinataire. Un même User peut conduire et réserver.

Exemple : A → B → C → D, capacité 3. Une réservation de 3 places A→B laisse 3 places B→D ; une réservation A→C occupe les segments A–B et B–C. L’intervalle est semi-ouvert [départ, arrivée[. Pour réserver plusieurs segments, prendre le minimum de leurs disponibilités, jamais la moyenne ni le total.

## Défendre la concurrence

Une simple vérification suivie d’un INSERT serait vulnérable : deux transactions liraient la même place libre. Chaque opération commence par verrouiller la ligne Trip avec FOR UPDATE. Après acquisition, elle lit les réservations et recalcule la capacité ; elle écrit réservation et paiement dans la même transaction. Une seconde transaction attend puis voit la réservation validée. Les annulations utilisent ce même verrou. La modification du véhicule prend d’abord son verrou, puis celui du trajet si nécessaire.

Ouvrir `tests/Integration/BusinessTest.php`, méthode de concurrence : le parent tient le verrou, démarre deux processus PHP distincts, observe leurs deux requêtes FOR UPDATE et leurs connexions distinctes, vérifie qu’ils restent actifs, puis libère le verrou. Résultat attendu : un succès, un refus de capacité ; le temps passé bloqué est contrôlé. Ce n’est pas un test séquentiel ni un mock de dépôt.

## Justifier les choix

- Montants entiers : pas d’erreur binaire des nombres flottants. Somme des prix par segment, quantité, snapshot du total dans Booking.
- Structure figée après réservation : évite qu’une étape réservée disparaisse ou change de prix/heure. Alternative plus riche : proposition de modification avec consentement des passagers ; hors périmètre.
- Paiement immédiat simulé : aucun état d’attente ne bloque les places indéfiniment, aucune carte collectée.
- Symfony/Twig : monolithe compréhensible, validation et Security standard, déploiement simple. Stimulus limite le JavaScript aux interactions utiles.
- Repli API explicitement marqué : une distance à vol d’oiseau corrigée n’est jamais présentée comme un résultat routier.
- Docker ne remplace pas les sauvegardes ou TLS ; le volume neuf valide l’initialisation, pas une certification d’exploitation.

## Réponses aux questions difficiles

**Le conducteur peut-il baisser les places ?** Uniquement sans réservation ; sinon refus sous verrou. **Une annulation peut-elle doubler le remboursement ?** La transition exige `confirmed`, sinon refus. **Un utilisateur peut-il changer des identifiants de stops dans le POST ?** Le service vérifie trajet commun, ordre, quantité, identité et état, indépendamment du navigateur. **Un avis peut-il être dupliqué par deux requêtes ?** Verrou du trajet plus unicité SQL (booking, author). **Pourquoi pas SQLite pour les tests ?** Ses mécanismes de verrouillage ne prouvent pas le comportement MySQL demandé.

## Apport de l’IA et limites à assumer

Codex a rédigé l’essentiel de l’implémentation et exécuté les vérifications dans cette session. Ne pas présenter ces actions comme une revue humaine personnelle. Étudier et exécuter soi-même les parcours et les tests avant l’entretien ; les traces montrent les propositions, erreurs d’environnement et corrections réelles. Avec une semaine supplémentaire : emails de confirmation/récupération, notifications, contrôles d’exploitation, tests d’accessibilité et compatibilité supplémentaires, hébergement dédié des API selon le trafic.
