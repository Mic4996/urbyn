<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251029205656 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE payment_bundle__mercadopago_connect_account (id INT AUTO_INCREMENT NOT NULL, profile_id INT NOT NULL, account_id VARCHAR(64) NOT NULL, email VARCHAR(255) NOT NULL, country VARCHAR(2) NOT NULL, access_token VARCHAR(512) NOT NULL, refresh_token VARCHAR(512) DEFAULT NULL, public_key VARCHAR(128) DEFAULT NULL, live_mode VARCHAR(128) DEFAULT NULL, expires_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetimetz_immutable)\', created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetimetz_immutable)\', UNIQUE INDEX UNIQ_8B6978C29B6B5FBA (account_id), UNIQUE INDEX UNIQ_8B6978C2CCFA12B8 (profile_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE payment_bundle__mercadopago_connect_account ADD CONSTRAINT FK_8B6978C2CCFA12B8 FOREIGN KEY (profile_id) REFERENCES workspace_profiles (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__mercadopago_connect_account DROP FOREIGN KEY FK_8B6978C2CCFA12B8');
        $this->addSql('DROP TABLE payment_bundle__mercadopago_connect_account');
    }
}
