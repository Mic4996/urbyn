<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260111125033 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__mercadopago_connect_account ADD allow_pix TINYINT(1) DEFAULT 1 NOT NULL, ADD allow_credit_card TINYINT(1) DEFAULT 1 NOT NULL, ADD allow_ticket TINYINT(1) DEFAULT 1 NOT NULL');
        $this->addSql('ALTER TABLE payment_bundle__stripe_connect_account ADD allow_pix TINYINT(1) DEFAULT 1 NOT NULL, ADD allow_credit_card TINYINT(1) DEFAULT 1 NOT NULL, ADD allow_ticket TINYINT(1) DEFAULT 1 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__mercadopago_connect_account DROP allow_pix, DROP allow_credit_card, DROP allow_ticket');
        $this->addSql('ALTER TABLE payment_bundle__stripe_connect_account DROP allow_pix, DROP allow_credit_card, DROP allow_ticket');
    }
}
