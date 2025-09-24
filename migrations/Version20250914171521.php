<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250914171521 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking_bookable_item ADD pickup_delivery_schedule DATETIME NOT NULL, CHANGE quantity_available quantity_available NUMERIC(8, 3) NOT NULL, CHANGE unit_amount unit_amount NUMERIC(8, 2) NOT NULL, CHANGE min_quantity min_quantity NUMERIC(8, 3) NOT NULL, CHANGE max_quantity max_quantity NUMERIC(8, 3) NOT NULL, CHANGE delivery_fee delivery_fee NUMERIC(8, 2) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking_bookable_item DROP pickup_delivery_schedule, CHANGE quantity_available quantity_available DOUBLE PRECISION NOT NULL, CHANGE min_quantity min_quantity INT NOT NULL, CHANGE max_quantity max_quantity INT NOT NULL, CHANGE unit_amount unit_amount NUMERIC(10, 2) NOT NULL, CHANGE delivery_fee delivery_fee NUMERIC(10, 2) NOT NULL');
    }
}
