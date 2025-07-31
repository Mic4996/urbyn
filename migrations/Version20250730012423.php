<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250730012423 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE commercial_accounts (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, logoPath VARCHAR(255) DEFAULT NULL, handle VARCHAR(20) NOT NULL, name VARCHAR(120) NOT NULL, slogan VARCHAR(255) DEFAULT NULL, category VARCHAR(100) NOT NULL, subcategory VARCHAR(100) DEFAULT NULL, createdAt DATETIME NOT NULL, modifiedAt DATETIME NOT NULL, INDEX IDX_76CC8CEDA76ED395 (user_id), UNIQUE INDEX UNIQUE_HANDLE (handle), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE commercial_accounts ADD CONSTRAINT FK_76CC8CEDA76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commercial_accounts DROP FOREIGN KEY FK_76CC8CEDA76ED395');
        $this->addSql('DROP TABLE commercial_accounts');
    }
}
