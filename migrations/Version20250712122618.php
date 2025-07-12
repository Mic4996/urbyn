<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250712122618 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE user__addresses (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, street VARBINARY(512) NOT NULL, number VARBINARY(512) DEFAULT NULL, district VARBINARY(512) NOT NULL, complement VARBINARY(512) DEFAULT NULL, city VARCHAR(124) NOT NULL, state VARCHAR(2) NOT NULL, postalCode VARCHAR(10) NOT NULL, coordsLat VARBINARY(512) NOT NULL, coordsLng VARBINARY(512) NOT NULL, modifiedAt DATETIME NOT NULL, createdAt DATETIME NOT NULL, UNIQUE INDEX UNIQ_853112E7A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE user__addresses ADD CONSTRAINT FK_853112E7A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user__addresses DROP FOREIGN KEY FK_853112E7A76ED395');
        $this->addSql('DROP TABLE user__addresses');
    }
}
