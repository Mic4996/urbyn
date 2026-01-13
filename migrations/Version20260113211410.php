<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260113211410 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__mercadopago_connect_account CHANGE allow_pix allow_pix TINYINT(1) DEFAULT 0 NOT NULL, CHANGE allow_credit_card allow_credit_card TINYINT(1) DEFAULT 0 NOT NULL, CHANGE allow_ticket allow_ticket TINYINT(1) DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE payment_bundle__stripe_connect_account CHANGE allow_pix allow_pix TINYINT(1) DEFAULT 0 NOT NULL, CHANGE allow_credit_card allow_credit_card TINYINT(1) DEFAULT 0 NOT NULL, CHANGE allow_ticket allow_ticket TINYINT(1) DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__mercadopago_connect_account CHANGE allow_pix allow_pix TINYINT(1) DEFAULT 1 NOT NULL, CHANGE allow_credit_card allow_credit_card TINYINT(1) DEFAULT 1 NOT NULL, CHANGE allow_ticket allow_ticket TINYINT(1) DEFAULT 1 NOT NULL');
        $this->addSql('ALTER TABLE payment_bundle__stripe_connect_account CHANGE allow_pix allow_pix TINYINT(1) DEFAULT 1 NOT NULL, CHANGE allow_credit_card allow_credit_card TINYINT(1) DEFAULT 1 NOT NULL, CHANGE allow_ticket allow_ticket TINYINT(1) DEFAULT 1 NOT NULL');
    }
}
