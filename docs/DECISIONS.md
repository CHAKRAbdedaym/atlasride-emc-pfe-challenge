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

## 2026-11-30 — secret de développement du squelette découvert au scan

Le scan de tous les objets Git a détecté APP_SECRET dans `.env.dev`, généré automatiquement par la recette Symfony au premier commit. Cette valeur de développement a été retirée de la configuration actuelle et le secret local remplacé par un nouveau secret aléatoire non versionné. Le runtime Docker utilise déjà un secret indépendant, créé au démarrage et persisté hors Git. Aucun secret de production ni clé d'API externe n'a été utilisé.

L'ancien commit conserve nécessairement cette valeur retirée : l'effacer exigerait une réécriture publiée, explicitement interdite par la mission. L'historique est donc conservé et l'incident documenté, sans prétendre que tous les anciens commits étaient dépourvus de cette valeur. Le scanner reconnaît uniquement son empreinte SHA-256 exacte dans ce fichier historique ; toute autre détection reste bloquante. La valeur elle-même n'est pas recopiée dans les nouveaux documents ni dans l'archive de traces.

## 2026-11-30 — revue finale des validations

L'adresse email est bornée à 180 caractères par Validator, comme sa colonne SQL, pour transformer une saisie excessive en erreur de formulaire plutôt qu'en erreur SQL. Les trajets publiés utilisent de 2 à 8 villes distinctes avec horaires strictement croissants ; ces limites, déjà appliquées dans TripPublisher, sont conservées pour rendre l'itinéraire et les portions sans ambiguïté.

## 2026-11-30 — cohérence du filtre de budget

La relecture de la requête a montré qu'en l'absence de villes saisies, un budget pouvait être comparé à une portion courte alors que la carte affichait le trajet complet. La recherche utilise désormais la première étape si le départ est omis, et la dernière si l'arrivée est omise. Le budget et la date portent ainsi sur la portion réellement affichée. Un test HTTP contrôle le cas sans villes avec budget 70 MAD : seuls les trois trajets complets éligibles des fixtures sont retournés.

## 2026-11-30 — correction du parcours de géocodage après QA Docker

Le navigateur sur Apache a trouvé un 422 : l'action de recherche géographique réutilisait la soumission complète de ville et déclenchait la validation des coordonnées encore vides. Le géocodage est désormais traité comme une recherche explicite protégée par CSRF, suivie d'une redirection 303 vers un formulaire prérempli, sans sauvegarde automatique. Un test avec réponse HTTP simulée vérifie le statut, les coordonnées et l'absence de création en base. Les tests fonctionnels initialisent maintenant leurs fixtures individuellement, avec garde sur le suffixe `_test`.

Le retrait du secret dans `.env.dev` supprime aussi toute affectation vide qui aurait priorité sur `.env.local`. Le chargement effectif du nouveau secret local (64 caractères, valeur non affichée) a été vérifié. Les documents de livraison et captures restent dans le dépôt mais sont exclus de l'image applicative ; l'image n'a pas besoin de ces artefacts.

## 2026-11-30 — saisies numériques vides et gestion des étapes

Des contraintes NotNull explicites complètent les bornes numériques des formulaires, notamment coordonnées de ville et note d'avis : une saisie vide doit produire une erreur de validation et jamais une erreur de type ou SQL. Deux scénarios HTTP négatifs l'attestent. Le contrôleur Stimulus des étapes désactive le retrait au minimum de deux et l'ajout au maximum de huit, préremplit le prix final à zéro et choisit son prochain index à partir des noms réels des champs, y compris après une suppression suivie d'une validation échouée.

## 2026-11-30 — rendre la preuve de concurrence observable et robuste

Le dernier passage Docker a dépassé la barrière de démarrage de 15 secondes. Le worker forçait debug=true alors que le conteneur définit APP_DEBUG=0, ce qui pouvait déclencher une compilation froide distincte. Le mode du parent est désormais transmis explicitement au worker ; démarrage borné à 60 secondes, erreurs des processus collectées et nettoyage assuré même en échec.

Le test contrôle maintenant deux identifiants MySQL distincts et observe simultanément leurs requêtes FOR UPDATE dans SHOW FULL PROCESSLIST avant de libérer le verrou parent. Un premier essai d'observation utilisait SHOW PROCESSLIST, qui tronque les requêtes à 100 caractères : le suffixe de verrouillage était invisible. FULL corrige cette erreur, conformément à la [documentation MySQL](https://dev.mysql.com/doc/refman/8.0/en/show-processlist.html). Aucun privilège PROCESS supplémentaire n'est nécessaire pour observer les connexions du même compte. Le test ciblé renforcé a réussi avec 14 assertions.
