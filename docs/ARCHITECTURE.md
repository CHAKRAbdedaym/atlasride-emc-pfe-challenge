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

## API et ressources cartographiques

`RoutePlanner` utilise HttpClient et un cache filesystem persistant (30 jours pour les succès, 60 secondes pour les échecs). Une recherche de ville est déclenchée explicitement dans l'administration, limitée au Maroc ; aucune autocomplétion ni transmission d'adresse personnelle. L'URL et le User-Agent sont configurables. Un verrou filesystem partagé entre les processus PHP et un horodatage imposent au moins 1,1 seconde entre appels d'un même service ; le verrou est conservé pendant la requête. Cette stratégie correspond à l'unique instance applicative du déploiement. Plusieurs instances exigeraient un limiteur distribué ou des services auto-hébergés.

Délais : 5 secondes d'inactivité, 8 secondes au maximum ; pas de redirections. Les structures JSON, coordonnées, géométries, distances et durées sont vérifiées. En cas d'échec, le trajet peut être créé avec estimation géographique Haversine × 1,3, clairement marquée `estimate`, sans géométrie routière. Les fixtures restent elles aussi marquées comme estimations ; aucune donnée approximative n'est présentée comme une route vérifiée.

OSRM fournit une géométrie GeoJSON et une distance par segment. Suggestion : distance en mètres × 0,045 centime, soit 0,45 MAD/km ; un minimum suggéré de 1 MAD par segment évite une proposition nulle ; le conducteur conserve le choix du prix. Leaflet et Stimulus sont compilés localement. Le fond de carte utilise les tuiles OSM, avec attribution, chargement normal à la demande et sans préchargement hors ligne. Les marqueurs et routes restent affichables même si le fond de carte échoue.

Politiques consultées le 30/11/2026 : [Nominatim](https://operations.osmfoundation.org/policies/nominatim/), [serveur OSRM FOSSGIS](https://routing.openstreetmap.de/about.html), [tuiles OpenStreetMap](https://operations.osmfoundation.org/policies/tiles/). Les services publics conviennent à cette démonstration modérée ; une exploitation à fort trafic nécessite d'autres fournisseurs ou un hébergement dédié.
