<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250910234204 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE plugins_booking_bookable_item (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, quantity_available DOUBLE PRECISION NOT NULL, unit_type VARCHAR(255) NOT NULL, unit_name VARCHAR(255) DEFAULT NULL, allowed_delivery_methods JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', unit_amount INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE plugins_booking_booking (id INT AUTO_INCREMENT NOT NULL, bookable_item_id INT NOT NULL, workspace_id INT NOT NULL, user_id INT DEFAULT NULL, quantity DOUBLE PRECISION NOT NULL, unit_amount INT NOT NULL, status VARCHAR(50) NOT NULL, details JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', client_name VARCHAR(255) NOT NULL, client_email VARCHAR(255) NOT NULL, client_phone VARCHAR(20) DEFAULT NULL, delivery_method VARCHAR(50) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_EFB5544212FA782C (bookable_item_id), INDEX IDX_EFB5544282D40A1F (workspace_id), INDEX IDX_EFB55442A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE plugins_booking_booking ADD CONSTRAINT FK_EFB5544212FA782C FOREIGN KEY (bookable_item_id) REFERENCES plugins_booking_bookable_item (id)');
        $this->addSql('ALTER TABLE plugins_booking_booking ADD CONSTRAINT FK_EFB5544282D40A1F FOREIGN KEY (workspace_id) REFERENCES workspace_profiles (id)');
        $this->addSql('ALTER TABLE plugins_booking_booking ADD CONSTRAINT FK_EFB55442A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking_booking DROP FOREIGN KEY FK_EFB5544212FA782C');
        $this->addSql('ALTER TABLE plugins_booking_booking DROP FOREIGN KEY FK_EFB5544282D40A1F');
        $this->addSql('ALTER TABLE plugins_booking_booking DROP FOREIGN KEY FK_EFB55442A76ED395');
        $this->addSql('DROP TABLE plugins_booking_bookable_item');
        $this->addSql('DROP TABLE plugins_booking_booking');
    }
}
