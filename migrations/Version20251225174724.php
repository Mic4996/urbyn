<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251225174724 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE workspace_profile__addresses (id INT AUTO_INCREMENT NOT NULL, profile_id INT NOT NULL, name VARCHAR(80) NOT NULL, street VARCHAR(100) NOT NULL, number VARCHAR(10) DEFAULT NULL, neighborhood VARCHAR(100) NOT NULL, complement VARCHAR(100) DEFAULT NULL, city VARCHAR(100) NOT NULL, state VARCHAR(2) NOT NULL, postalCode VARCHAR(10) NOT NULL, coordsLat NUMERIC(10, 8) NOT NULL, coordsLng NUMERIC(10, 8) NOT NULL, modifiedAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', createdAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', isMainAddress TINYINT(1) DEFAULT 0 NOT NULL, UNIQUE INDEX UNIQ_398D8B8CCFA12B8 (profile_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE workspace_profile__addresses ADD CONSTRAINT FK_398D8B8CCFA12B8 FOREIGN KEY (profile_id) REFERENCES workspace_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commercial__addresses DROP FOREIGN KEY FK_388D670381B0ECB2');
        $this->addSql('DROP TABLE commercial__addresses');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE commercial__addresses (id INT AUTO_INCREMENT NOT NULL, commercial_account_id INT NOT NULL, name VARCHAR(80) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, street VARCHAR(100) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, number VARCHAR(10) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, neighborhood VARCHAR(100) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, complement VARCHAR(100) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, city VARCHAR(100) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, state VARCHAR(2) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, postalCode VARCHAR(10) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, coordsLat NUMERIC(10, 8) NOT NULL, coordsLng NUMERIC(10, 8) NOT NULL, modifiedAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', createdAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', isMainAddress TINYINT(1) DEFAULT 0 NOT NULL, INDEX IDX_388D670381B0ECB2 (commercial_account_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE commercial__addresses ADD CONSTRAINT FK_388D670381B0ECB2 FOREIGN KEY (commercial_account_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE workspace_profile__addresses DROP FOREIGN KEY FK_398D8B8CCFA12B8');
        $this->addSql('DROP TABLE workspace_profile__addresses');
    }
}
