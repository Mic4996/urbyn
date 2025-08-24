<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250823124029 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE feature__plugins (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, description VARCHAR(255) NOT NULL, unitAmount INT DEFAULT 0 NOT NULL, active TINYINT(1) DEFAULT 1 NOT NULL, created DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE feature__plugins__instalations (id INT AUTO_INCREMENT NOT NULL, profile_id INT NOT NULL, plugin_id INT NOT NULL, installedAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_F5E130D7CCFA12B8 (profile_id), INDEX IDX_F5E130D7EC942BCF (plugin_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE feature__plugins__instalations ADD CONSTRAINT FK_F5E130D7CCFA12B8 FOREIGN KEY (profile_id) REFERENCES workspace_profiles (id)');
        $this->addSql('ALTER TABLE feature__plugins__instalations ADD CONSTRAINT FK_F5E130D7EC942BCF FOREIGN KEY (plugin_id) REFERENCES feature__plugins (id)');
        $this->addSql('ALTER TABLE modules__plugins__instalations DROP FOREIGN KEY FK_C97C48F4EC942BCF');
        $this->addSql('ALTER TABLE modules__plugins__instalations DROP FOREIGN KEY FK_C97C48F4CCFA12B8');
        $this->addSql('DROP TABLE modules__plugins');
        $this->addSql('DROP TABLE modules__plugins__instalations');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE modules__plugins (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, description VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, unitAmount INT DEFAULT 0 NOT NULL, active TINYINT(1) DEFAULT 1 NOT NULL, created DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE modules__plugins__instalations (id INT AUTO_INCREMENT NOT NULL, profile_id INT NOT NULL, plugin_id INT NOT NULL, installedAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_C97C48F4CCFA12B8 (profile_id), INDEX IDX_C97C48F4EC942BCF (plugin_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE modules__plugins__instalations ADD CONSTRAINT FK_C97C48F4EC942BCF FOREIGN KEY (plugin_id) REFERENCES modules__plugins (id)');
        $this->addSql('ALTER TABLE modules__plugins__instalations ADD CONSTRAINT FK_C97C48F4CCFA12B8 FOREIGN KEY (profile_id) REFERENCES workspace_profiles (id)');
        $this->addSql('ALTER TABLE feature__plugins__instalations DROP FOREIGN KEY FK_F5E130D7CCFA12B8');
        $this->addSql('ALTER TABLE feature__plugins__instalations DROP FOREIGN KEY FK_F5E130D7EC942BCF');
        $this->addSql('DROP TABLE feature__plugins');
        $this->addSql('DROP TABLE feature__plugins__instalations');
    }
}
