<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260402145119 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE booking__order_items DROP FOREIGN KEY FK_DEA2CE8116D7D77E');
        $this->addSql('ALTER TABLE booking__shopping_list_item DROP FOREIGN KEY FK_271A9BDD16D7D77E');
        $this->addSql('ALTER TABLE booking__order_items DROP FOREIGN KEY FK_DEA2CE8142D08E73');
        $this->addSql('ALTER TABLE booking__shopping_list_item DROP FOREIGN KEY FK_271A9BDD42D08E73');
        $this->addSql('ALTER TABLE booking__item_colors DROP FOREIGN KEY FK_F865E561126F525E');
        $this->addSql('ALTER TABLE booking__item_sizes DROP FOREIGN KEY FK_D8E9B708126F525E');
        $this->addSql('DROP TABLE booking__item_colors');
        $this->addSql('DROP TABLE booking__item_sizes');
        $this->addSql('DROP INDEX IDX_DEA2CE8116D7D77E ON booking__order_items');
        $this->addSql('DROP INDEX IDX_DEA2CE8142D08E73 ON booking__order_items');
        $this->addSql('ALTER TABLE booking__order_items DROP item_color_id, DROP item_size_id');
        $this->addSql('DROP INDEX IDX_271A9BDD16D7D77E ON booking__shopping_list_item');
        $this->addSql('DROP INDEX IDX_271A9BDD42D08E73 ON booking__shopping_list_item');
        $this->addSql('ALTER TABLE booking__shopping_list_item DROP item_color_id, DROP item_size_id');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE booking__item_colors (id INT AUTO_INCREMENT NOT NULL, item_id INT NOT NULL, name VARCHAR(50) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, hex VARCHAR(7) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, price_modifier_cents INT DEFAULT 0 NOT NULL, INDEX IDX_F865E561126F525E (item_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE booking__item_sizes (id INT AUTO_INCREMENT NOT NULL, item_id INT NOT NULL, abbreviation VARCHAR(5) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, name VARCHAR(20) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, price_modifier_cents INT DEFAULT 0 NOT NULL, INDEX IDX_D8E9B708126F525E (item_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE booking__item_colors ADD CONSTRAINT FK_F865E561126F525E FOREIGN KEY (item_id) REFERENCES booking__items (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking__item_sizes ADD CONSTRAINT FK_D8E9B708126F525E FOREIGN KEY (item_id) REFERENCES booking__items (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking__order_items ADD item_color_id INT DEFAULT NULL, ADD item_size_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE booking__order_items ADD CONSTRAINT FK_DEA2CE8116D7D77E FOREIGN KEY (item_color_id) REFERENCES booking__item_colors (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE booking__order_items ADD CONSTRAINT FK_DEA2CE8142D08E73 FOREIGN KEY (item_size_id) REFERENCES booking__item_sizes (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_DEA2CE8116D7D77E ON booking__order_items (item_color_id)');
        $this->addSql('CREATE INDEX IDX_DEA2CE8142D08E73 ON booking__order_items (item_size_id)');
        $this->addSql('ALTER TABLE booking__shopping_list_item ADD item_color_id INT DEFAULT NULL, ADD item_size_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE booking__shopping_list_item ADD CONSTRAINT FK_271A9BDD42D08E73 FOREIGN KEY (item_size_id) REFERENCES booking__item_sizes (id)');
        $this->addSql('ALTER TABLE booking__shopping_list_item ADD CONSTRAINT FK_271A9BDD16D7D77E FOREIGN KEY (item_color_id) REFERENCES booking__item_colors (id)');
        $this->addSql('CREATE INDEX IDX_271A9BDD16D7D77E ON booking__shopping_list_item (item_color_id)');
        $this->addSql('CREATE INDEX IDX_271A9BDD42D08E73 ON booking__shopping_list_item (item_size_id)');
    }
}
