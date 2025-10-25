<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251018003003 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1F12FA782C');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD item_name VARCHAR(255) NOT NULL, CHANGE bookable_item_id bookable_item_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1F12FA782C FOREIGN KEY (bookable_item_id) REFERENCES plugins_booking__bookable_item (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1F12FA782C');
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP item_name, CHANGE bookable_item_id bookable_item_id INT NOT NULL');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1F12FA782C FOREIGN KEY (bookable_item_id) REFERENCES plugins_booking__bookable_item (id)');
    }
}
