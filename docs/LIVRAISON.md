# Livraison AtlasRide — Sujet 3

Candidat : **Chakra Abdedaym**. Échéance officielle : **mercredi 2 décembre 2026 à 22h00, heure du Maroc**. Aucun email n’a été envoyé par Codex.

## Dépôt et lancement

Dépôt public : https://github.com/CHAKRAbdedaym/atlasride-emc-pfe-challenge

```sh
git clone git@github.com:CHAKRAbdedaym/atlasride-emc-pfe-challenge.git
cd atlasride-emc-pfe-challenge
docker compose up --build
```

URL locale : http://localhost:8080. Comptes fictifs `driver@atlasride.example`, `passenger@atlasride.example`, `admin@atlasride.example` ; mot de passe de démonstration `AtlasRide-Demo-2026!`.

Les cinq niveaux sont implémentés ; les preuves d’exécution et leurs limites sont dans [TESTS.md](TESTS.md). Voir la [matrice officielle](EXIGENCES.md) et le [guide d’entretien](ENTRETIEN.md).

## Résultats finaux observés

**48 tests / 183 assertions dans Docker et en CI**, deux scénarios Chrome sur Docker réussis, console vide, API réelles Nominatim et OSRM vérifiées. Deux migrations et fixtures appliquées sur un volume neuf ; données et secret de session conservés au redémarrage. Composer, configuration Symfony, Twig, YAML, Doctrine et formatage vérifiés. PDF d'une page A4. Les rapports et le détail des échecs corrigés figurent dans [TESTS.md](TESTS.md).

## Historique authentique

- `0f6a18f` : squelette Symfony 7.4, premier commit immédiatement poussé.
- `9890885` : exigences et premières décisions.
- `aba42d2` : modèle, migrations et démonstration MySQL.
- `f463aab` : capacité par segment, paiements, annulations, avis et concurrence.
- `0b1f8b5` : produit français responsive et parcours de bout en bout.
- `0865672` : Nominatim et OSRM.
- `ed052cc` : verrous véhicule, UTC, CHECK et contrôles qualité.
- `7092fa2` : scénarios supplémentaires et correction du formatage CI.
- `89bc2be` : Docker, installation, PDF et documents de remise.

- `bb339ea` : retrait du secret de développement et scan historique.
- `89e81f2` : cohérence du filtre de budget.
- `200a469` : géocodage prérempli sans soumission prématurée.
- `ea1ba11` : validations numériques et étapes dynamiques.
- `4a01d1b` : observation SQL réelle des transactions concurrentes.

Les commits ultérieurs ajoutent les résultats effectivement observés. Aucun squash, rebase publié, force push, date fabriquée ou co-auteur IA. Auteur local : Chakra Abdedaym, email noreply associé au compte GitHub numérique vérifié. Le contrôle final compare HEAD à origin/main et l’auteur attribué par GitHub.

## Auto-évaluation indicative

Cette estimation est une **auto-évaluation technique**, pas une note EMC. Elle reste conditionnée à la validation personnelle de la note et à la capacité du candidat à expliquer le travail.

| Critère officiel | Maximum | Estimation | Justification et réserve |
|---|---:|---:|---|
| Historique Git | 15 | 15 | Dépôt public dès le squelette, étapes conservées et poussées |
| Note conceptuelle | 10 | 8 | Une page, fondée sur les faits ; motivation personnelle à valider |
| Modèle et décisions | 10 | 9 | ER, contraintes, choix datés et cinq réponses ; revue indépendante absente |
| Tests automatisés | 10 | 9 | Unitaires, MySQL, HTTP, Chrome et vraie concurrence ; pas de test de charge exhaustif |
| Niveau 1 — Modéliser | 15 | 14 | Modèle, migrations, fixtures, administration ; édition/suppression volontairement conservatrices |
| Niveau 2 — Règles | 15 | 14 | Segments, verrous, cycles et avis testés ; ordonnancements concurrents non exhaustifs |
| Niveau 3 — Produit | 10 | 9 | Parcours fonctionnels, responsive et captures ; validation utilisateurs indépendante absente |
| Niveau 4 — API | 7 | 7 | Deux services requis, carte, prix, politiques, mocks et réseau réel |
| Niveau 5 — Livrer | 8 | 7 | Docker et volume neuf sur le poste ; pas de machine physique indépendante |
| **Total** | **100** | **92** | Estimation technique |
| Traces IA | 15 | 12 | Session réelle filtrée, erreurs/corrections et résultats ; pas de feedback humain inventé |
| **Avec bonus** | **115** | **104** | À confirmer par l’évaluateur |

## Limites et vérifications personnelles

La note PDF est un brouillon : le candidat doit confirmer sa motivation et s’approprier l’architecture. Pas de vérification d’email, de récupération de mot de passe, de notifications, de messagerie ni de paiement réel. Pas d’hébergement public, de test de charge ni d’audit de sécurité indépendant revendiqué. API publiques sans SLA, limiteur prévu pour une instance. Le snapshot Debian doit être actualisé pour une exploitation prolongée. Les données fictives sont relatives à leur première initialisation et peuvent vieillir.

La suppression des trajets réservés et des objets utilisés est volontairement empêchée ; l’annulation et le remboursement préservent l’historique. L’administrateur crée les comptes/trajets via les mêmes parcours validés que les membres. Les montants sont simulés.

Le scan a trouvé une valeur APP_SECRET de développement générée par la recette dans le premier commit. Elle est retirée de la configuration actuelle et le secret local renouvelé. Le runtime Docker possède son secret indépendant. L'ancienne valeur reste visible dans l'historique conservé ; son empreinte exacte est documentée, sans prétendre effacer le commit ou qualifier ce secret de production. Aucun secret actif de production ni clé d'API n'a été utilisé.

## Pièces à remettre

- `docs/Note_Conceptuelle_Chakra_Abdedaym.pdf` : une page A4 ; source HTML fournie.
- Hors dépôt : `../traces-ia-atlasride.zip`, avec LISEZMOI, conversation anonymisée, appels/résultats et manifeste de l’export.
- Aucun autre échange IA n’a été utilisé. Les messages postérieurs à la date du manifeste, dont la réponse finale, peuvent être ajoutés manuellement si souhaité. Ajouter seulement d’éventuelles nouvelles conversations réellement utilisées et assainies.

## Checklist avant envoi

- [ ] Lire la note et confirmer/remplacer la motivation personnelle signalée.
- [ ] Exécuter soi-même un parcours passager et conducteur et lire le guide d’entretien.
- [ ] Vérifier les derniers résultats CI et l’accès public au dépôt.
- [ ] Vérifier le PDF d’une page et ouvrir le ZIP assaini.
- [ ] Envoyer avant le 02/12/2026 à 22h00 au Maroc.

Les vérifications automatisées et opérations Git réalisées par Codex sont détaillées dans TESTS et l’archive ; ces cases correspondent aux actions personnelles de remise encore nécessaires.

## Brouillon d’email — à envoyer personnellement

**À :** pfe@educationmedia.ma  
**Objet :** PFE Challenge EMC 2026 — Sujet 3 — Chakra Abdedaym — AtlasRide

Bonjour,

Je vous transmets ma réalisation du PFE Challenge EMC 2026 pour le **Sujet 3 — Plateforme de covoiturage régional**, intitulée **AtlasRide**.

Dépôt GitHub public : https://github.com/CHAKRAbdedaym/atlasride-emc-pfe-challenge

Le dépôt contient l’application Symfony 7.4/MySQL 8, son historique complet, les tests automatisés, la documentation du modèle et des décisions, ainsi que l’environnement Docker et le guide d’installation.

Vous trouverez en pièces jointes ma note conceptuelle d’une page et l’archive de mes traces d’utilisation de l’IA. Les modalités de lancement, comptes de démonstration et résultats des vérifications sont documentés dans le dépôt.

Je reste disponible pour vous présenter le projet et ses choix techniques lors d’un échange.

Cordialement,  
Chakra Abdedaym

**Pièces jointes à ajouter :** Note_Conceptuelle_Chakra_Abdedaym.pdf ; traces-ia-atlasride.zip.
