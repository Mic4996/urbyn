<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250918153412 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE booking_item_colors (id INT AUTO_INCREMENT NOT NULL, item_id INT NOT NULL, name VARCHAR(50) NOT NULL, hex VARCHAR(7) DEFAULT NULL, INDEX IDX_63DC6D99126F525E (item_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE booking_item_sizes (id INT AUTO_INCREMENT NOT NULL, item_id INT NOT NULL, name VARCHAR(20) NOT NULL, abbreviation VARCHAR(5) DEFAULT NULL, INDEX IDX_5A3FFC8126F525E (item_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE booking_item_colors ADD CONSTRAINT FK_63DC6D99126F525E FOREIGN KEY (item_id) REFERENCES plugins_booking_bookable_item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking_item_sizes ADD CONSTRAINT FK_5A3FFC8126F525E FOREIGN KEY (item_id) REFERENCES plugins_booking_bookable_item (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE booking_item_colors DROP FOREIGN KEY FK_63DC6D99126F525E');
        $this->addSql('ALTER TABLE booking_item_sizes DROP FOREIGN KEY FK_5A3FFC8126F525E');
        $this->addSql('DROP TABLE booking_item_colors');
        $this->addSql('DROP TABLE booking_item_sizes');
    }
}
