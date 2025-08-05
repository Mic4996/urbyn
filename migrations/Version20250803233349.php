<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250803233349 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE commercial_account_addresses (id INT AUTO_INCREMENT NOT NULL, profile_id INT NOT NULL, name VARCHAR(80) NOT NULL, street VARCHAR(100) NOT NULL, number VARCHAR(10) DEFAULT NULL, district VARCHAR(100) NOT NULL, complement VARCHAR(100) DEFAULT NULL, city VARCHAR(100) NOT NULL, state VARCHAR(2) NOT NULL, postalCode VARCHAR(10) NOT NULL, coordsLat NUMERIC(10, 8) NOT NULL, coordsLng NUMERIC(10, 8) NOT NULL, modifiedAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', createdAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', isMainAddress TINYINT(1) DEFAULT 0 NOT NULL, INDEX IDX_23807B42CCFA12B8 (profile_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE commercial_account_settings (id INT AUTO_INCREMENT NOT NULL, profile_id INT NOT NULL, modifiedAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', createdAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', isActive TINYINT(1) DEFAULT 1 NOT NULL, absenceMessage VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_C65BAAE4CCFA12B8 (profile_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE commercial_account_addresses ADD CONSTRAINT FK_23807B42CCFA12B8 FOREIGN KEY (profile_id) REFERENCES commercial_accounts (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commercial_account_settings ADD CONSTRAINT FK_C65BAAE4CCFA12B8 FOREIGN KEY (profile_id) REFERENCES commercial_accounts (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commercial_account_addresses DROP FOREIGN KEY FK_23807B42CCFA12B8');
        $this->addSql('ALTER TABLE commercial_account_settings DROP FOREIGN KEY FK_C65BAAE4CCFA12B8');
        $this->addSql('DROP TABLE commercial_account_addresses');
        $this->addSql('DROP TABLE commercial_account_settings');
    }
}
