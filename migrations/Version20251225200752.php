<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251225200752 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE workspace_profile__daily_hours (id INT AUTO_INCREMENT NOT NULL, weekday_hour_id INT DEFAULT NULL, weekday VARCHAR(3) NOT NULL, isBusinessOpen TINYINT(1) NOT NULL, openingTime TIME NOT NULL, closingTime TIME NOT NULL, additionalOpeningTime TIME NOT NULL, additionalClosingTime TIME NOT NULL, isAdditionalTimeSaved TINYINT(1) NOT NULL, INDEX IDX_92D8FE392E3D2CC9 (weekday_hour_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE workspace_profile__weekday_hours (id INT AUTO_INCREMENT NOT NULL, profile_id INT NOT NULL, hourType VARCHAR(50) NOT NULL, createdAt DATETIME NOT NULL, modifiedAt DATETIME NOT NULL, UNIQUE INDEX UNIQ_15C545DCCCFA12B8 (profile_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE workspace_profile__daily_hours ADD CONSTRAINT FK_92D8FE392E3D2CC9 FOREIGN KEY (weekday_hour_id) REFERENCES workspace_profile__weekday_hours (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE workspace_profile__weekday_hours ADD CONSTRAINT FK_15C545DCCCFA12B8 FOREIGN KEY (profile_id) REFERENCES workspace_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commercial__daily_hours DROP FOREIGN KEY FK_CE371C42207BA676');
        $this->addSql('ALTER TABLE commercial__weekday_hours DROP FOREIGN KEY FK_970A3A5A81B0ECB2');
        $this->addSql('DROP TABLE commercial__daily_hours');
        $this->addSql('DROP TABLE commercial__weekday_hours');
        $this->addSql('ALTER TABLE workspace_profile__addresses DROP INDEX UNIQ_398D8B8CCFA12B8, ADD INDEX IDX_398D8B8CCFA12B8 (profile_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE commercial__daily_hours (id INT AUTO_INCREMENT NOT NULL, commercial_weekday_hour_id INT DEFAULT NULL, weekday VARCHAR(3) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, isBusinessOpen TINYINT(1) NOT NULL, openingTime TIME NOT NULL, closingTime TIME NOT NULL, additionalOpeningTime TIME NOT NULL, additionalClosingTime TIME NOT NULL, isAdditionalTimeSaved TINYINT(1) NOT NULL, INDEX IDX_CE371C42207BA676 (commercial_weekday_hour_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE commercial__weekday_hours (id INT AUTO_INCREMENT NOT NULL, commercial_account_id INT NOT NULL, hourType VARCHAR(50) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, createdAt DATETIME NOT NULL, modifiedAt DATETIME NOT NULL, UNIQUE INDEX UNIQ_970A3A5A81B0ECB2 (commercial_account_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE commercial__daily_hours ADD CONSTRAINT FK_CE371C42207BA676 FOREIGN KEY (commercial_weekday_hour_id) REFERENCES commercial__weekday_hours (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commercial__weekday_hours ADD CONSTRAINT FK_970A3A5A81B0ECB2 FOREIGN KEY (commercial_account_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE workspace_profile__daily_hours DROP FOREIGN KEY FK_92D8FE392E3D2CC9');
        $this->addSql('ALTER TABLE workspace_profile__weekday_hours DROP FOREIGN KEY FK_15C545DCCCFA12B8');
        $this->addSql('DROP TABLE workspace_profile__daily_hours');
        $this->addSql('DROP TABLE workspace_profile__weekday_hours');
        $this->addSql('ALTER TABLE workspace_profile__addresses DROP INDEX IDX_398D8B8CCFA12B8, ADD UNIQUE INDEX UNIQ_398D8B8CCFA12B8 (profile_id)');
    }
}
