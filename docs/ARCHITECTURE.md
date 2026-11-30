# Architecture et intégrité

Symfony 7.4 sert les contrôleurs HTTP, formulaires avec CSRF et vues Twig échappées. Doctrine ORM représente le domaine ; les services portent les règles. Les contrôleurs ne décident pas de la capacité. MySQL 8 est la base de développement, de test et de déploiement.

```mermaid
sequenceDiagram
    participant A as Passager A
    participant DB as MySQL / trajet
    participant B as Passager B
    A->>DB: BEGIN + SELECT FOR UPDATE trajet
    B->>DB: BEGIN + SELECT FOR UPDATE même trajet
    Note over B,DB: attente du verrou
    A->>DB: Lire réservations, vérifier segments
    A->>DB: INSERT réservation + paiement simulé
    A->>DB: COMMIT
    DB-->>B: verrou acquis après COMMIT A
    B->>DB: Relire réservations et recalculer
    Note over B,DB: refuser si capacité insuffisante
    B->>DB: COMMIT ou ROLLBACK
```

Le verrou parent sérialise aussi annulations, clôture, modifications et avis. Il n'y a aucun appel réseau pendant la réservation. Les lectures de capacité sont faites après acquisition du verrou. L'écriture des deux entités réservation/paiement est atomique. Les erreurs métier déclenchent un rollback et un message utilisateur, sans paiement partiel. Un verrou par trajet permet à deux trajets différents d'être réservés indépendamment.

```mermaid
stateDiagram-v2
    [*] --> confirmed: réservation + paiement paid
    confirmed --> cancelled: annulation avant embarquement / remboursement
    confirmed --> completed: conducteur clôture après arrivée
    completed --> completed: avis unique dans chaque sens
```

Trajet : published → cancelled avant départ ; published → completed après arrivée. Une réservation déjà créée fige durablement la structure du trajet. Paiement : paid → refunded seulement lors de l'annulation ; aucun prestataire ni donnée de carte.

Les fixtures sont fictives et initialisées seulement sur une base vide. La commande explicite doctrine:fixtures:load est destructive et réservée aux tests/démonstrations. app:seed ne purge rien.
