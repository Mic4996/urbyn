<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250814003758 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE commercial_account__handle_history (id INT AUTO_INCREMENT NOT NULL, commercial_account_id INT NOT NULL, handle VARCHAR(20) NOT NULL, changedAt DATETIME NOT NULL, INDEX IDX_EB4BA1781B0ECB2 (commercial_account_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE commercial_account__handle_history ADD CONSTRAINT FK_EB4BA1781B0ECB2 FOREIGN KEY (commercial_account_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commercial_account__handle_history DROP FOREIGN KEY FK_EB4BA1781B0ECB2');
        $this->addSql('DROP TABLE commercial_account__handle_history');
    }
}
