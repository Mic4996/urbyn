<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251001132756 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE commercial__pix_account (id INT AUTO_INCREMENT NOT NULL, commercial_account_id INT NOT NULL, pix_key_type VARCHAR(20) NOT NULL, pix_key_value VARCHAR(255) NOT NULL, pix_account_holder VARCHAR(255) DEFAULT NULL, pix_bank_name VARCHAR(255) DEFAULT NULL, is_pix_enabled TINYINT(1) NOT NULL, UNIQUE INDEX UNIQ_5B7C05C381B0ECB2 (commercial_account_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE commercial__pix_account ADD CONSTRAINT FK_5B7C05C381B0ECB2 FOREIGN KEY (commercial_account_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE pix_account DROP FOREIGN KEY FK_9F70C5D881B0ECB2');
        $this->addSql('DROP TABLE pix_account');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE pix_account (id INT AUTO_INCREMENT NOT NULL, commercial_account_id INT NOT NULL, pix_key_type VARCHAR(20) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, pix_key_value VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, pix_account_holder VARCHAR(255) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, pix_bank_name VARCHAR(255) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, is_pix_enabled TINYINT(1) NOT NULL, UNIQUE INDEX UNIQ_9F70C5D881B0ECB2 (commercial_account_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE pix_account ADD CONSTRAINT FK_9F70C5D881B0ECB2 FOREIGN KEY (commercial_account_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commercial__pix_account DROP FOREIGN KEY FK_5B7C05C381B0ECB2');
        $this->addSql('DROP TABLE commercial__pix_account');
    }
}
