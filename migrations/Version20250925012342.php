<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250925012342 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE plugins_booking__order_items (id INT AUTO_INCREMENT NOT NULL, bookable_item_id INT NOT NULL, order_id INT NOT NULL, bookable_item_color_id INT DEFAULT NULL, bookable_item_size_id INT DEFAULT NULL, quantity DOUBLE PRECISION NOT NULL, INDEX IDX_5A63D1F12FA782C (bookable_item_id), INDEX IDX_5A63D1F8D9F6D38 (order_id), INDEX IDX_5A63D1F51D25D87 (bookable_item_color_id), INDEX IDX_5A63D1FF595089D (bookable_item_size_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE plugins_booking__orders (id INT AUTO_INCREMENT NOT NULL, catalog_id INT NOT NULL, user_id INT NOT NULL, status VARCHAR(50) DEFAULT \'draft\' NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_13A5A3F1CC3C66FC (catalog_id), INDEX IDX_13A5A3F1A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1F12FA782C FOREIGN KEY (bookable_item_id) REFERENCES plugins_booking__bookable_item (id)');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1F8D9F6D38 FOREIGN KEY (order_id) REFERENCES plugins_booking__orders (id)');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1F51D25D87 FOREIGN KEY (bookable_item_color_id) REFERENCES plugins_booking__bookable_item_colors (id)');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1FF595089D FOREIGN KEY (bookable_item_size_id) REFERENCES plugins_booking__bookable_item_sizes (id)');
        $this->addSql('ALTER TABLE plugins_booking__orders ADD CONSTRAINT FK_13A5A3F1CC3C66FC FOREIGN KEY (catalog_id) REFERENCES plugins_booking__catalog (id)');
        $this->addSql('ALTER TABLE plugins_booking__orders ADD CONSTRAINT FK_13A5A3F1A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE plugins_booking__booking DROP FOREIGN KEY FK_6DF26A7512FA782C');
        $this->addSql('ALTER TABLE plugins_booking__booking DROP FOREIGN KEY FK_6DF26A75A76ED395');
        $this->addSql('ALTER TABLE plugins_booking__booking DROP FOREIGN KEY FK_6DF26A75CC3C66FC');
        $this->addSql('DROP TABLE plugins_booking__booking');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE plugins_booking__booking (id INT AUTO_INCREMENT NOT NULL, bookable_item_id INT NOT NULL, catalog_id INT NOT NULL, user_id INT DEFAULT NULL, quantity DOUBLE PRECISION NOT NULL, unit_amount INT NOT NULL, status VARCHAR(50) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, details JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', client_name VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, client_email VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, client_phone VARCHAR(20) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, delivery_method VARCHAR(50) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_6DF26A75CC3C66FC (catalog_id), INDEX IDX_6DF26A75A76ED395 (user_id), INDEX IDX_6DF26A7512FA782C (bookable_item_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE plugins_booking__booking ADD CONSTRAINT FK_6DF26A7512FA782C FOREIGN KEY (bookable_item_id) REFERENCES plugins_booking__bookable_item (id)');
        $this->addSql('ALTER TABLE plugins_booking__booking ADD CONSTRAINT FK_6DF26A75A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE plugins_booking__booking ADD CONSTRAINT FK_6DF26A75CC3C66FC FOREIGN KEY (catalog_id) REFERENCES plugins_booking__catalog (id)');
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1F12FA782C');
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1F8D9F6D38');
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1F51D25D87');
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1FF595089D');
        $this->addSql('ALTER TABLE plugins_booking__orders DROP FOREIGN KEY FK_13A5A3F1CC3C66FC');
        $this->addSql('ALTER TABLE plugins_booking__orders DROP FOREIGN KEY FK_13A5A3F1A76ED395');
        $this->addSql('DROP TABLE plugins_booking__order_items');
        $this->addSql('DROP TABLE plugins_booking__orders');
    }
}
