<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260203211834 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__payment_method_setting ADD accept_cash TINYINT(1) DEFAULT 0 NOT NULL, ADD accept_card_on_delivery TINYINT(1) DEFAULT 0 NOT NULL, ADD accept_pix_on_delivery TINYINT(1) DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__payment_method_setting DROP accept_cash, DROP accept_card_on_delivery, DROP accept_pix_on_delivery');
    }
}
