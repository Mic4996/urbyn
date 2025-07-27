<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250726015105 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE user_cards (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, cardId VARCHAR(255) NOT NULL, brand VARCHAR(255) NOT NULL, expMonth INT DEFAULT 0 NOT NULL, expYear INT DEFAULT 0 NOT NULL, funding VARCHAR(50) NOT NULL, last4 VARCHAR(4) NOT NULL, name VARCHAR(255) NOT NULL, defaultCard TINYINT(1) DEFAULT 0 NOT NULL, INDEX IDX_E600A3A5A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user_subscriptions (user_id INT NOT NULL, product_id INT NOT NULL, subscriptionId VARCHAR(255) NOT NULL, subscriptionStatus VARCHAR(50) DEFAULT \'incomplete\' NOT NULL, createdAt DATETIME NOT NULL, trialEndsAt DATETIME DEFAULT NULL, currentPeriodStart DATETIME DEFAULT NULL, currentPeriodEnd DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_EAF92751A76ED395 (user_id), INDEX IDX_EAF927514584665A (product_id), PRIMARY KEY(subscriptionId)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE user_cards ADD CONSTRAINT FK_E600A3A5A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_subscriptions ADD CONSTRAINT FK_EAF92751A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_subscriptions ADD CONSTRAINT FK_EAF927514584665A FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE products CHANGE created created DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', CHANGE updated updated DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user_cards DROP FOREIGN KEY FK_E600A3A5A76ED395');
        $this->addSql('ALTER TABLE user_subscriptions DROP FOREIGN KEY FK_EAF92751A76ED395');
        $this->addSql('ALTER TABLE user_subscriptions DROP FOREIGN KEY FK_EAF927514584665A');
        $this->addSql('DROP TABLE user_cards');
        $this->addSql('DROP TABLE user_subscriptions');
        $this->addSql('ALTER TABLE products CHANGE created created DATETIME NOT NULL, CHANGE updated updated DATETIME NOT NULL');
    }
}
