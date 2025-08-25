<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250825023510 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE bundle_support__chat_presence (id INT AUTO_INCREMENT NOT NULL, ticket_id INT NOT NULL, user_last_seen_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', admin_last_seen_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_26A17B15700047D2 (ticket_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE bundle_support__support_messages (id INT AUTO_INCREMENT NOT NULL, ticket_id INT NOT NULL, author_id INT DEFAULT NULL, content LONGTEXT NOT NULL, telegramMessageId INT DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', isContentEdited TINYINT(1) DEFAULT 0 NOT NULL, INDEX IDX_B2580A3B700047D2 (ticket_id), INDEX IDX_B2580A3BF675F31B (author_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE bundle_support__support_tickets (id INT AUTO_INCREMENT NOT NULL, assigned_admin_id INT DEFAULT NULL, user_id INT NOT NULL, telegram_notification_id VARCHAR(255) DEFAULT NULL, subject VARCHAR(100) NOT NULL, status VARCHAR(255) NOT NULL, priority VARCHAR(255) NOT NULL, type VARCHAR(50) NOT NULL, modifiedAt DATETIME NOT NULL, createdAt DATETIME NOT NULL, claimed_via VARCHAR(50) DEFAULT NULL, INDEX IDX_890CE6719268419 (assigned_admin_id), INDEX IDX_890CE67A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE bundle_support__ticket_events (id INT AUTO_INCREMENT NOT NULL, ticket_id INT NOT NULL, event_type VARCHAR(50) NOT NULL, payload JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', created_at DATETIME NOT NULL, INDEX IDX_52315601700047D2 (ticket_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE bundle_support__chat_presence ADD CONSTRAINT FK_26A17B15700047D2 FOREIGN KEY (ticket_id) REFERENCES bundle_support__support_tickets (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE bundle_support__support_messages ADD CONSTRAINT FK_B2580A3B700047D2 FOREIGN KEY (ticket_id) REFERENCES bundle_support__support_tickets (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE bundle_support__support_messages ADD CONSTRAINT FK_B2580A3BF675F31B FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE bundle_support__support_tickets ADD CONSTRAINT FK_890CE6719268419 FOREIGN KEY (assigned_admin_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE bundle_support__support_tickets ADD CONSTRAINT FK_890CE67A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE bundle_support__ticket_events ADD CONSTRAINT FK_52315601700047D2 FOREIGN KEY (ticket_id) REFERENCES bundle_support__support_tickets (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE bundle_support__chat_presence DROP FOREIGN KEY FK_26A17B15700047D2');
        $this->addSql('ALTER TABLE bundle_support__support_messages DROP FOREIGN KEY FK_B2580A3B700047D2');
        $this->addSql('ALTER TABLE bundle_support__support_messages DROP FOREIGN KEY FK_B2580A3BF675F31B');
        $this->addSql('ALTER TABLE bundle_support__support_tickets DROP FOREIGN KEY FK_890CE6719268419');
        $this->addSql('ALTER TABLE bundle_support__support_tickets DROP FOREIGN KEY FK_890CE67A76ED395');
        $this->addSql('ALTER TABLE bundle_support__ticket_events DROP FOREIGN KEY FK_52315601700047D2');
        $this->addSql('DROP TABLE bundle_support__chat_presence');
        $this->addSql('DROP TABLE bundle_support__support_messages');
        $this->addSql('DROP TABLE bundle_support__support_tickets');
        $this->addSql('DROP TABLE bundle_support__ticket_events');
    }
}
