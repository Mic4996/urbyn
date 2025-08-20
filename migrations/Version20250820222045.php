<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250820222045 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE commercial__daily_hours (id INT AUTO_INCREMENT NOT NULL, commercial_weekday_hour_id INT DEFAULT NULL, weekday VARCHAR(3) NOT NULL, isBusinessOpen TINYINT(1) NOT NULL, openingTime TIME NOT NULL, closingTime TIME NOT NULL, additionalOpeningTime TIME NOT NULL, additionalClosingTime TIME NOT NULL, isAdditionalTimeSaved TINYINT(1) NOT NULL, INDEX IDX_CE371C42207BA676 (commercial_weekday_hour_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE commercial__weekday_hours (id INT AUTO_INCREMENT NOT NULL, commercial_account_id INT NOT NULL, hourType VARCHAR(50) NOT NULL, createdAt DATETIME NOT NULL, modifiedAt DATETIME NOT NULL, UNIQUE INDEX UNIQ_970A3A5A81B0ECB2 (commercial_account_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE commercial__daily_hours ADD CONSTRAINT FK_CE371C42207BA676 FOREIGN KEY (commercial_weekday_hour_id) REFERENCES commercial__weekday_hours (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commercial__weekday_hours ADD CONSTRAINT FK_970A3A5A81B0ECB2 FOREIGN KEY (commercial_account_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commercial__daily_hours DROP FOREIGN KEY FK_CE371C42207BA676');
        $this->addSql('ALTER TABLE commercial__weekday_hours DROP FOREIGN KEY FK_970A3A5A81B0ECB2');
        $this->addSql('DROP TABLE commercial__daily_hours');
        $this->addSql('DROP TABLE commercial__weekday_hours');
    }
}
