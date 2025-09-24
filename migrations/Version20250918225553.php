<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250918225553 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE plugins_booking__bookable_item (id INT AUTO_INCREMENT NOT NULL, catalog_id INT NOT NULL, name VARCHAR(255) NOT NULL, description TINYTEXT DEFAULT NULL, image_path VARCHAR(255) DEFAULT NULL, quantity_available NUMERIC(8, 3) DEFAULT \'0.000\' NOT NULL, min_quantity NUMERIC(8, 3) DEFAULT \'0.000\' NOT NULL, max_quantity NUMERIC(8, 3) DEFAULT \'0.000\' NOT NULL, unit_type VARCHAR(255) NOT NULL, unit_amount NUMERIC(8, 2) DEFAULT \'0.00\' NOT NULL, is_available TINYINT(1) DEFAULT 1 NOT NULL, is_available_for_pickup TINYINT(1) DEFAULT 1 NOT NULL, is_available_for_delivery TINYINT(1) DEFAULT 1 NOT NULL, delivery_fee NUMERIC(8, 2) DEFAULT \'0.00\' NOT NULL, pickup_delivery_schedule DATETIME NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_679A0B3ECC3C66FC (catalog_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE plugins_booking__bookable_item_colors (id INT AUTO_INCREMENT NOT NULL, item_id INT NOT NULL, name VARCHAR(50) NOT NULL, hex VARCHAR(7) DEFAULT NULL, INDEX IDX_9451FADB126F525E (item_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE plugins_booking__bookable_item_sizes (id INT AUTO_INCREMENT NOT NULL, item_id INT NOT NULL, name VARCHAR(20) NOT NULL, abbreviation VARCHAR(5) DEFAULT NULL, INDEX IDX_EA63E05C126F525E (item_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE plugins_booking__booking (id INT AUTO_INCREMENT NOT NULL, bookable_item_id INT NOT NULL, catalog_id INT NOT NULL, user_id INT DEFAULT NULL, quantity DOUBLE PRECISION NOT NULL, unit_amount INT NOT NULL, status VARCHAR(50) NOT NULL, details JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', client_name VARCHAR(255) NOT NULL, client_email VARCHAR(255) NOT NULL, client_phone VARCHAR(20) DEFAULT NULL, delivery_method VARCHAR(50) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_6DF26A7512FA782C (bookable_item_id), INDEX IDX_6DF26A75CC3C66FC (catalog_id), INDEX IDX_6DF26A75A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE plugins_booking__catalog (id INT AUTO_INCREMENT NOT NULL, workspace_id INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_96D2B5EC82D40A1F (workspace_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE plugins_booking__settings (id INT AUTO_INCREMENT NOT NULL, catalog_id INT NOT NULL, has_colors TINYINT(1) DEFAULT 0 NOT NULL, has_sizes TINYINT(1) DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_A4CC2422CC3C66FC (catalog_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE plugins_booking__bookable_item ADD CONSTRAINT FK_679A0B3ECC3C66FC FOREIGN KEY (catalog_id) REFERENCES plugins_booking__catalog (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE plugins_booking__bookable_item_colors ADD CONSTRAINT FK_9451FADB126F525E FOREIGN KEY (item_id) REFERENCES plugins_booking__bookable_item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE plugins_booking__bookable_item_sizes ADD CONSTRAINT FK_EA63E05C126F525E FOREIGN KEY (item_id) REFERENCES plugins_booking__bookable_item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE plugins_booking__booking ADD CONSTRAINT FK_6DF26A7512FA782C FOREIGN KEY (bookable_item_id) REFERENCES plugins_booking__bookable_item (id)');
        $this->addSql('ALTER TABLE plugins_booking__booking ADD CONSTRAINT FK_6DF26A75CC3C66FC FOREIGN KEY (catalog_id) REFERENCES plugins_booking__catalog (id)');
        $this->addSql('ALTER TABLE plugins_booking__booking ADD CONSTRAINT FK_6DF26A75A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE plugins_booking__catalog ADD CONSTRAINT FK_96D2B5EC82D40A1F FOREIGN KEY (workspace_id) REFERENCES workspace_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE plugins_booking__settings ADD CONSTRAINT FK_A4CC2422CC3C66FC FOREIGN KEY (catalog_id) REFERENCES plugins_booking__catalog (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking__bookable_item DROP FOREIGN KEY FK_679A0B3ECC3C66FC');
        $this->addSql('ALTER TABLE plugins_booking__bookable_item_colors DROP FOREIGN KEY FK_9451FADB126F525E');
        $this->addSql('ALTER TABLE plugins_booking__bookable_item_sizes DROP FOREIGN KEY FK_EA63E05C126F525E');
        $this->addSql('ALTER TABLE plugins_booking__booking DROP FOREIGN KEY FK_6DF26A7512FA782C');
        $this->addSql('ALTER TABLE plugins_booking__booking DROP FOREIGN KEY FK_6DF26A75CC3C66FC');
        $this->addSql('ALTER TABLE plugins_booking__booking DROP FOREIGN KEY FK_6DF26A75A76ED395');
        $this->addSql('ALTER TABLE plugins_booking__catalog DROP FOREIGN KEY FK_96D2B5EC82D40A1F');
        $this->addSql('ALTER TABLE plugins_booking__settings DROP FOREIGN KEY FK_A4CC2422CC3C66FC');
        $this->addSql('DROP TABLE plugins_booking__bookable_item');
        $this->addSql('DROP TABLE plugins_booking__bookable_item_colors');
        $this->addSql('DROP TABLE plugins_booking__bookable_item_sizes');
        $this->addSql('DROP TABLE plugins_booking__booking');
        $this->addSql('DROP TABLE plugins_booking__catalog');
        $this->addSql('DROP TABLE plugins_booking__settings');
    }
}
