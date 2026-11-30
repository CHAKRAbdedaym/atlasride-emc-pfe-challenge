# Modèle relationnel

```mermaid
erDiagram
    USER ||--o{ VEHICLE : possede
    USER ||--o{ TRIP : conduit
    VEHICLE ||--o{ TRIP : transporte
    TRIP ||--|{ TRIP_STOP : ordonne
    CITY ||--o{ TRIP_STOP : localise
    TRIP ||--o{ BOOKING : accueille
    USER ||--o{ BOOKING : reserve
    TRIP_STOP ||--o{ BOOKING : embarquement
    TRIP_STOP ||--o{ BOOKING : debarquement
    BOOKING ||--|| PAYMENT : simule
    BOOKING ||--o{ REVIEW : autorise
    USER ||--o{ REVIEW : auteur
    USER ||--o{ REVIEW : destinataire
    USER {
        int id PK
        string email UK
        string name
        string password
        json roles
    }
    VEHICLE {
        int id PK
        int owner_id FK
        string model
        string color
        int seats
    }
    CITY {
        int id PK
        string name UK
        decimal latitude
        decimal longitude
    }
    TRIP {
        int id PK
        int driver_id FK
        int vehicle_id FK
        int seats
        string status
        string description
        json geometry
        string route_source
        int duration_seconds
    }
    TRIP_STOP {
        int id PK
        int trip_id FK
        int city_id FK
        int position
        datetime departs_at
        int price_to_next
        int distance_to_next
    }
    BOOKING {
        int id PK
        int trip_id FK
        int passenger_id FK
        int departure_stop_id FK
        int arrival_stop_id FK
        int quantity
        int amount_cents
        string status
        datetime created_at
    }
    PAYMENT {
        int id PK
        int booking_id FK,UK
        int amount_cents
        string status
        string reference UK
    }
    REVIEW {
        int id PK
        int booking_id FK
        int author_id FK
        int recipient_id FK
        int rating
        string comment
        datetime created_at
    }
```

Les clés étrangères interdisent la suppression d'objets référencés. Seules les étapes d'un trajet sans réservation sont remplaçables. Unicités : email, nom de ville, (trajet, position), paiement par réservation, référence de paiement et (réservation, auteur d'avis). Index métier : (ville, horaire), (trajet, statut de réservation), statut du trajet ; Doctrine indexe également les FK.

Tous les montants sont des entiers en centimes de MAD ; les distances sont des mètres et durées des secondes. Les coordonnées utilisent DECIMAL(10,7). Les dates sont enregistrées en UTC, affichées en Africa/Casablanca ; les formulaires locaux sont convertis explicitement. Les horaires sont strictement croissants et les positions contiguës à partir de zéro.

Une réservation référence deux étapes du même trajet, dans l'ordre. Ces invariants inter-entités sont vérifiés dans les services sous verrou. Les contraintes simples sont aussi validées côté serveur et dans MySQL. Aucun compteur global de places n'est stocké : la disponibilité dérive des réservations confirmées, ce qui évite les désynchronisations.

Pour chaque segment i : capacité disponible = places du trajet − somme des quantités des réservations confirmées dont départ.position ≤ i < arrivée.position. La disponibilité d'une portion est le minimum de ces valeurs. Une réservation annulée ne consomme plus de capacité ; l'historique et le paiement restent conservés.
