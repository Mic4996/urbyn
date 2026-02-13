<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260207135318 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1F42D08E73');
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1F16D7D77E');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1F42D08E73 FOREIGN KEY (item_size_id) REFERENCES plugins_booking__item_sizes (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1F16D7D77E FOREIGN KEY (item_color_id) REFERENCES plugins_booking__item_colors (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1F16D7D77E');
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1F42D08E73');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1F16D7D77E FOREIGN KEY (item_color_id) REFERENCES plugins_booking__item_colors (id)');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1F42D08E73 FOREIGN KEY (item_size_id) REFERENCES plugins_booking__item_sizes (id)');
    }
}
