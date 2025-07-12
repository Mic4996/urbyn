<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250711014839 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE user__email_changes (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, token VARCHAR(255) NOT NULL, oldEmail VARCHAR(255) NOT NULL, newEmail VARCHAR(255) NOT NULL, createdAt DATETIME NOT NULL, expiresAt DATETIME NOT NULL, completedAt DATETIME DEFAULT NULL, confirmedOldEmail TINYINT(1) NOT NULL, confirmedOldEmailAt DATETIME DEFAULT NULL, confirmedNewEmail TINYINT(1) NOT NULL, confirmedNewEmailAt DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_59354F855F37A13B (token), INDEX IDX_59354F85A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE user__email_changes ADD CONSTRAINT FK_59354F85A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user__email_changes DROP FOREIGN KEY FK_59354F85A76ED395');
        $this->addSql('DROP TABLE user__email_changes');
    }
}
