<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260323165216 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE user__identification (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, document_cpf VARBINARY(512) NOT NULL, full_name VARBINARY(512) NOT NULL, birth_date VARBINARY(512) NOT NULL, status VARCHAR(20) DEFAULT NULL, rejection_note LONGTEXT DEFAULT NULL, failed_attempts INT NOT NULL, metadata JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_8742430DA76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE user__identification ADD CONSTRAINT FK_8742430DA76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user__identification DROP FOREIGN KEY FK_8742430DA76ED395');
        $this->addSql('DROP TABLE user__identification');
    }
}
