<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260130150005 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE workspace_profile__slug_change_history (id INT AUTO_INCREMENT NOT NULL, workspace_profile_id INT NOT NULL, slug VARCHAR(20) NOT NULL, changed_at DATETIME NOT NULL, INDEX IDX_8B7809DE254D9BB7 (workspace_profile_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE workspace_profile__slug_change_history ADD CONSTRAINT FK_8B7809DE254D9BB7 FOREIGN KEY (workspace_profile_id) REFERENCES workspace_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commercial__handle_history DROP FOREIGN KEY FK_A5F408D581B0ECB2');
        $this->addSql('DROP TABLE commercial__handle_history');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE commercial__handle_history (id INT AUTO_INCREMENT NOT NULL, commercial_account_id INT NOT NULL, handle VARCHAR(20) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, changedAt DATETIME NOT NULL, INDEX IDX_A5F408D581B0ECB2 (commercial_account_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE commercial__handle_history ADD CONSTRAINT FK_A5F408D581B0ECB2 FOREIGN KEY (commercial_account_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE workspace_profile__slug_change_history DROP FOREIGN KEY FK_8B7809DE254D9BB7');
        $this->addSql('DROP TABLE workspace_profile__slug_change_history');
    }
}
