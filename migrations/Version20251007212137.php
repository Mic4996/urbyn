<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251007212137 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE payment_bundle__stripe_connect_account (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, account_id VARCHAR(64) NOT NULL, country VARCHAR(2) NOT NULL, email VARCHAR(255) NOT NULL, business_type VARCHAR(20) DEFAULT NULL, created_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetimetz_immutable)\', details_submitted TINYINT(1) DEFAULT NULL, charges_enabled TINYINT(1) DEFAULT NULL, payouts_enabled TINYINT(1) DEFAULT NULL, UNIQUE INDEX UNIQ_5CF995859B6B5FBA (account_id), INDEX IDX_5CF99585A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE payment_bundle__stripe_connect_account ADD CONSTRAINT FK_5CF99585A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__stripe_connect_account DROP FOREIGN KEY FK_5CF99585A76ED395');
        $this->addSql('DROP TABLE payment_bundle__stripe_connect_account');
    }
}
