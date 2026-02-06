<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260205232609 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_E52FFDEE4A36D3FB ON orders');
        $this->addSql('ALTER TABLE orders ADD shipping_fee_cents INT DEFAULT 0 NOT NULL, ADD subtotal_cents INT DEFAULT 0 NOT NULL, ADD total_cents INT DEFAULT 0 NOT NULL, DROP customer_email, DROP delivery_type_fee, DROP subtotal, DROP total, DROP guest_identifier, CHANGE customer_name customer_name VARCHAR(180) NOT NULL, CHANGE customer_phone customer_phone VARCHAR(25) NOT NULL');
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1F51D25D87');
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1F12FA782C');
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1FF595089D');
        $this->addSql('DROP INDEX IDX_5A63D1FF595089D ON plugins_booking__order_items');
        $this->addSql('DROP INDEX IDX_5A63D1F12FA782C ON plugins_booking__order_items');
        $this->addSql('DROP INDEX IDX_5A63D1F51D25D87 ON plugins_booking__order_items');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD item_id INT DEFAULT NULL, ADD item_color_id INT DEFAULT NULL, ADD item_size_id INT DEFAULT NULL, ADD unit_price_cents INT DEFAULT 0 NOT NULL, DROP bookable_item_id, DROP bookable_item_color_id, DROP bookable_item_size_id, DROP unit_price, CHANGE quantity quantity INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1F126F525E FOREIGN KEY (item_id) REFERENCES plugins_booking__items (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1F16D7D77E FOREIGN KEY (item_color_id) REFERENCES plugins_booking__item_colors (id)');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1F42D08E73 FOREIGN KEY (item_size_id) REFERENCES plugins_booking__item_sizes (id)');
        $this->addSql('CREATE INDEX IDX_5A63D1F126F525E ON plugins_booking__order_items (item_id)');
        $this->addSql('CREATE INDEX IDX_5A63D1F16D7D77E ON plugins_booking__order_items (item_color_id)');
        $this->addSql('CREATE INDEX IDX_5A63D1F42D08E73 ON plugins_booking__order_items (item_size_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE orders ADD customer_email VARCHAR(180) DEFAULT NULL, ADD delivery_type_fee NUMERIC(8, 2) DEFAULT \'0.00\' NOT NULL, ADD subtotal NUMERIC(8, 2) DEFAULT \'0.00\' NOT NULL, ADD total NUMERIC(8, 2) DEFAULT \'0.00\' NOT NULL, ADD guest_identifier VARCHAR(36) DEFAULT NULL, DROP shipping_fee_cents, DROP subtotal_cents, DROP total_cents, CHANGE customer_name customer_name VARCHAR(180) DEFAULT NULL, CHANGE customer_phone customer_phone VARCHAR(20) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_E52FFDEE4A36D3FB ON orders (guest_identifier)');
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1F126F525E');
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1F16D7D77E');
        $this->addSql('ALTER TABLE plugins_booking__order_items DROP FOREIGN KEY FK_5A63D1F42D08E73');
        $this->addSql('DROP INDEX IDX_5A63D1F126F525E ON plugins_booking__order_items');
        $this->addSql('DROP INDEX IDX_5A63D1F16D7D77E ON plugins_booking__order_items');
        $this->addSql('DROP INDEX IDX_5A63D1F42D08E73 ON plugins_booking__order_items');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD bookable_item_id INT DEFAULT NULL, ADD bookable_item_color_id INT DEFAULT NULL, ADD bookable_item_size_id INT DEFAULT NULL, ADD unit_price NUMERIC(8, 2) DEFAULT \'0.00\' NOT NULL, DROP item_id, DROP item_color_id, DROP item_size_id, DROP unit_price_cents, CHANGE quantity quantity NUMERIC(8, 3) DEFAULT \'0.000\' NOT NULL');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1F51D25D87 FOREIGN KEY (bookable_item_color_id) REFERENCES plugins_booking__item_colors (id)');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1F12FA782C FOREIGN KEY (bookable_item_id) REFERENCES plugins_booking__items (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE plugins_booking__order_items ADD CONSTRAINT FK_5A63D1FF595089D FOREIGN KEY (bookable_item_size_id) REFERENCES plugins_booking__item_sizes (id)');
        $this->addSql('CREATE INDEX IDX_5A63D1FF595089D ON plugins_booking__order_items (bookable_item_size_id)');
        $this->addSql('CREATE INDEX IDX_5A63D1F12FA782C ON plugins_booking__order_items (bookable_item_id)');
        $this->addSql('CREATE INDEX IDX_5A63D1F51D25D87 ON plugins_booking__order_items (bookable_item_color_id)');
    }
}
