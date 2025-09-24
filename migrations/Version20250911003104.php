<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250911003104 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking_bookable_item ADD workspace_id INT NOT NULL');
        $this->addSql('ALTER TABLE plugins_booking_bookable_item ADD CONSTRAINT FK_848695A682D40A1F FOREIGN KEY (workspace_id) REFERENCES workspace_profiles (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_848695A682D40A1F ON plugins_booking_bookable_item (workspace_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking_bookable_item DROP FOREIGN KEY FK_848695A682D40A1F');
        $this->addSql('DROP INDEX IDX_848695A682D40A1F ON plugins_booking_bookable_item');
        $this->addSql('ALTER TABLE plugins_booking_bookable_item DROP workspace_id');
    }
}
