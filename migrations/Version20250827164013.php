<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250827164013 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE core__push_subscriptions (id INT AUTO_INCREMENT NOT NULL, user_id INT DEFAULT NULL, endpoint LONGTEXT NOT NULL, public_key VARCHAR(255) DEFAULT NULL, auth_token VARCHAR(255) DEFAULT NULL, INDEX IDX_9505C500A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE core__push_subscriptions ADD CONSTRAINT FK_9505C500A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE core__push_subscriptions DROP FOREIGN KEY FK_9505C500A76ED395');
        $this->addSql('DROP TABLE core__push_subscriptions');
    }
}
