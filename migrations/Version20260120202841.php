<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260120202841 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking ADD delivery_fee_cents INT DEFAULT 0 NOT NULL, ADD minimum_order_value_cents INT DEFAULT 0 NOT NULL, DROP delivery_fee, DROP minimum_order_value');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking ADD delivery_fee NUMERIC(8, 2) DEFAULT \'0.00\' NOT NULL, ADD minimum_order_value NUMERIC(8, 2) DEFAULT \'0.00\' NOT NULL, DROP delivery_fee_cents, DROP minimum_order_value_cents');
    }
}
