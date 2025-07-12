<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250711170340 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_59354F855F37A13B ON user__email_changes');
        $this->addSql('ALTER TABLE user__email_changes DROP token, DROP expiresAt, DROP completedAt, DROP confirmedOldEmail, DROP confirmedNewEmail, DROP confirmedNewEmailAt');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user__email_changes ADD token VARCHAR(255) NOT NULL, ADD expiresAt DATETIME NOT NULL, ADD completedAt DATETIME DEFAULT NULL, ADD confirmedOldEmail TINYINT(1) NOT NULL, ADD confirmedNewEmail TINYINT(1) NOT NULL, ADD confirmedNewEmailAt DATETIME DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_59354F855F37A13B ON user__email_changes (token)');
    }
}
