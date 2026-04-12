<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260411190250 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE user__favorites (id INT AUTO_INCREMENT NOT NULL, user_id INT DEFAULT NULL, target_type VARCHAR(50) NOT NULL, target_id VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_E920704A76ED395 (user_id), INDEX idx_user_favorite_type (user_id, target_type), UNIQUE INDEX uniq_user_favorite_item (user_id, target_type, target_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE user__favorites ADD CONSTRAINT FK_E920704A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user__favorites DROP FOREIGN KEY FK_E920704A76ED395');
        $this->addSql('DROP TABLE user__favorites');
    }
}
