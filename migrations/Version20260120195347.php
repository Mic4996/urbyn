<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260120195347 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE booking__shopping_list (id INT AUTO_INCREMENT NOT NULL, booking_id INT NOT NULL, customer_id INT DEFAULT NULL, session_id VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_9FE1F873301C60 (booking_id), INDEX IDX_9FE1F879395C3F3 (customer_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE booking__shopping_list_item (id INT AUTO_INCREMENT NOT NULL, item_id INT NOT NULL, shopping_list_id INT NOT NULL, item_color_id INT DEFAULT NULL, item_size_id INT DEFAULT NULL, quantity NUMERIC(8, 3) DEFAULT \'0.000\' NOT NULL, unit_price_cents INT NOT NULL, INDEX IDX_271A9BDD126F525E (item_id), INDEX IDX_271A9BDD23245BF9 (shopping_list_id), INDEX IDX_271A9BDD16D7D77E (item_color_id), INDEX IDX_271A9BDD42D08E73 (item_size_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE booking__shopping_list ADD CONSTRAINT FK_9FE1F873301C60 FOREIGN KEY (booking_id) REFERENCES plugins_booking (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking__shopping_list ADD CONSTRAINT FK_9FE1F879395C3F3 FOREIGN KEY (customer_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking__shopping_list_item ADD CONSTRAINT FK_271A9BDD126F525E FOREIGN KEY (item_id) REFERENCES plugins_booking__items (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking__shopping_list_item ADD CONSTRAINT FK_271A9BDD23245BF9 FOREIGN KEY (shopping_list_id) REFERENCES booking__shopping_list (id)');
        $this->addSql('ALTER TABLE booking__shopping_list_item ADD CONSTRAINT FK_271A9BDD16D7D77E FOREIGN KEY (item_color_id) REFERENCES plugins_booking__item_colors (id)');
        $this->addSql('ALTER TABLE booking__shopping_list_item ADD CONSTRAINT FK_271A9BDD42D08E73 FOREIGN KEY (item_size_id) REFERENCES plugins_booking__item_sizes (id)');
        $this->addSql('ALTER TABLE plugins_booking__item_colors ADD price_modifier_cents INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE plugins_booking__item_sizes ADD price_modifier_cents INT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE booking__shopping_list DROP FOREIGN KEY FK_9FE1F873301C60');
        $this->addSql('ALTER TABLE booking__shopping_list DROP FOREIGN KEY FK_9FE1F879395C3F3');
        $this->addSql('ALTER TABLE booking__shopping_list_item DROP FOREIGN KEY FK_271A9BDD126F525E');
        $this->addSql('ALTER TABLE booking__shopping_list_item DROP FOREIGN KEY FK_271A9BDD23245BF9');
        $this->addSql('ALTER TABLE booking__shopping_list_item DROP FOREIGN KEY FK_271A9BDD16D7D77E');
        $this->addSql('ALTER TABLE booking__shopping_list_item DROP FOREIGN KEY FK_271A9BDD42D08E73');
        $this->addSql('DROP TABLE booking__shopping_list');
        $this->addSql('DROP TABLE booking__shopping_list_item');
        $this->addSql('ALTER TABLE plugins_booking__item_colors DROP price_modifier_cents');
        $this->addSql('ALTER TABLE plugins_booking__item_sizes DROP price_modifier_cents');
    }
}
