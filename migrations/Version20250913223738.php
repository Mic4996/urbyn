<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250913223738 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking_bookable_item ADD min_quantity INT NOT NULL, ADD max_quantity INT NOT NULL, ADD is_available TINYINT(1) DEFAULT 1 NOT NULL, CHANGE description description TINYTEXT DEFAULT NULL, CHANGE unit_amount unit_amount DOUBLE PRECISION NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking_bookable_item DROP min_quantity, DROP max_quantity, DROP is_available, CHANGE description description LONGTEXT DEFAULT NULL, CHANGE unit_amount unit_amount INT NOT NULL');
    }
}
