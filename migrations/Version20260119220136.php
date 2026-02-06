<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260119220136 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1F12FA782C FOREIGN KEY (bookable_item_id) REFERENCES plugins_booking__items (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1F51D25D87 FOREIGN KEY (bookable_item_color_id) REFERENCES plugins_booking__item_colors (id)');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1FF595089D FOREIGN KEY (bookable_item_size_id) REFERENCES plugins_booking__item_sizes (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1F12FA782C');
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1F51D25D87');
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1FF595089D');
    }
}
