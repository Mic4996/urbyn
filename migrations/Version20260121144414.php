<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260121144414 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking__items CHANGE quantity_available quantity_available INT DEFAULT 0 NOT NULL, CHANGE min_quantity min_quantity INT DEFAULT 0 NOT NULL, CHANGE max_quantity max_quantity INT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking__items CHANGE quantity_available quantity_available NUMERIC(8, 3) DEFAULT \'0.000\' NOT NULL, CHANGE min_quantity min_quantity NUMERIC(8, 3) DEFAULT \'0.000\' NOT NULL, CHANGE max_quantity max_quantity NUMERIC(8, 3) DEFAULT \'0.000\' NOT NULL');
    }
}
