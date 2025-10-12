<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251010211041 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE payment_bundle__pix_account (id INT AUTO_INCREMENT NOT NULL, profile_id INT NOT NULL, pix_key_type VARCHAR(20) NOT NULL, pix_key_value VARBINARY(512) NOT NULL, pix_account_holder VARBINARY(512) NOT NULL, pix_bank_name VARBINARY(512) NOT NULL, is_pix_enabled TINYINT(1) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_3E5C8814CCFA12B8 (profile_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE payment_bundle__pix_account ADD CONSTRAINT FK_3E5C8814CCFA12B8 FOREIGN KEY (profile_id) REFERENCES workspace_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commercial__pix_account DROP FOREIGN KEY FK_5B7C05C381B0ECB2');
        $this->addSql('DROP TABLE commercial__pix_account');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE commercial__pix_account (id INT AUTO_INCREMENT NOT NULL, commercial_account_id INT NOT NULL, pix_key_type VARCHAR(20) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, pix_key_value VARBINARY(512) NOT NULL, pix_account_holder VARBINARY(512) NOT NULL, pix_bank_name VARBINARY(512) NOT NULL, is_pix_enabled TINYINT(1) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_5B7C05C381B0ECB2 (commercial_account_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE commercial__pix_account ADD CONSTRAINT FK_5B7C05C381B0ECB2 FOREIGN KEY (commercial_account_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE payment_bundle__pix_account DROP FOREIGN KEY FK_3E5C8814CCFA12B8');
        $this->addSql('DROP TABLE payment_bundle__pix_account');
    }
}
