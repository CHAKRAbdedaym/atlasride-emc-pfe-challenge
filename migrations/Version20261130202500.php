<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130202500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add database checks for capacity, money, ratings and lifecycle states';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE vehicle ADD CONSTRAINT vehicle_seats CHECK (seats BETWEEN 1 AND 8)');
        $this->addSql('ALTER TABLE trip ADD CONSTRAINT trip_seats CHECK (seats BETWEEN 1 AND 8)');
        $this->addSql("ALTER TABLE trip ADD CONSTRAINT trip_lifecycle CHECK (status IN ('published','cancelled','completed'))");
        $this->addSql('ALTER TABLE trip_stop ADD CONSTRAINT stop_values CHECK (position >= 0 AND price_to_next >= 0 AND distance_to_next >= 0)');
        $this->addSql('ALTER TABLE booking ADD CONSTRAINT booking_values CHECK (quantity BETWEEN 1 AND 8 AND amount_cents >= 0)');
        $this->addSql("ALTER TABLE booking ADD CONSTRAINT booking_lifecycle CHECK (status IN ('confirmed','cancelled','completed'))");
        $this->addSql('ALTER TABLE payment ADD CONSTRAINT payment_values CHECK (amount_cents >= 0)');
        $this->addSql("ALTER TABLE payment ADD CONSTRAINT payment_lifecycle CHECK (status IN ('paid','refunded'))");
        $this->addSql('ALTER TABLE review ADD CONSTRAINT review_rating CHECK (rating BETWEEN 1 AND 5 AND author_id <> recipient_id)');
        $this->addSql('ALTER TABLE city ADD CONSTRAINT city_coordinates CHECK (latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE city DROP CHECK city_coordinates');
        $this->addSql('ALTER TABLE review DROP CHECK review_rating');
        $this->addSql('ALTER TABLE payment DROP CHECK payment_lifecycle');
        $this->addSql('ALTER TABLE payment DROP CHECK payment_values');
        $this->addSql('ALTER TABLE booking DROP CHECK booking_lifecycle');
        $this->addSql('ALTER TABLE booking DROP CHECK booking_values');
        $this->addSql('ALTER TABLE trip_stop DROP CHECK stop_values');
        $this->addSql('ALTER TABLE trip DROP CHECK trip_lifecycle');
        $this->addSql('ALTER TABLE trip DROP CHECK trip_seats');
        $this->addSql('ALTER TABLE vehicle DROP CHECK vehicle_seats');
    }
}
