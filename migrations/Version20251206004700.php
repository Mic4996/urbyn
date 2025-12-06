<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251206004700 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE prices DROP FOREIGN KEY FK_E4CB6D594584665A');
        $this->addSql('ALTER TABLE product_features DROP FOREIGN KEY FK_7470B6844584665A');
        $this->addSql('ALTER TABLE product_features DROP FOREIGN KEY FK_7470B68460E4B879');
        $this->addSql('ALTER TABLE user_cards DROP FOREIGN KEY FK_E600A3A5A76ED395');
        $this->addSql('ALTER TABLE user_subscriptions DROP FOREIGN KEY FK_EAF92751A76ED395');
        $this->addSql('ALTER TABLE user_subscriptions DROP FOREIGN KEY FK_EAF927514584665A');
        $this->addSql('DROP TABLE features');
        $this->addSql('DROP TABLE prices');
        $this->addSql('DROP TABLE products');
        $this->addSql('DROP TABLE product_features');
        $this->addSql('DROP TABLE user_cards');
        $this->addSql('DROP TABLE user_subscriptions');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE features (id INT AUTO_INCREMENT NOT NULL, featureId VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, lookupKey VARCHAR(80) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, active TINYINT(1) DEFAULT 1 NOT NULL, name VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, metadata JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE prices (id INT AUTO_INCREMENT NOT NULL, product_id INT DEFAULT NULL, priceId VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, currency VARCHAR(3) CHARACTER SET utf8mb4 DEFAULT \'brl\' NOT NULL COLLATE `utf8mb4_unicode_ci`, active TINYINT(1) DEFAULT 1 NOT NULL, taxBehavior VARCHAR(20) CHARACTER SET utf8mb4 DEFAULT \'unspecified\' NOT NULL COLLATE `utf8mb4_unicode_ci`, unitAmount INT DEFAULT 0 NOT NULL, metadata JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', created DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', recurring_interval VARCHAR(20) CHARACTER SET utf8mb4 DEFAULT \'month\' NOT NULL COLLATE `utf8mb4_unicode_ci`, recurring_intervalCount INT NOT NULL, recurring_trialPeriodDays INT DEFAULT NULL, recurring_usageType VARCHAR(20) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, UNIQUE INDEX UNIQ_E4CB6D594584665A (product_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE products (id INT AUTO_INCREMENT NOT NULL, productId VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, active TINYINT(1) DEFAULT 1 NOT NULL, name VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, description LONGTEXT CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, metadata JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', taxCode VARCHAR(255) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, created DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', productType VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, UNIQUE INDEX productId_unique (productId), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE product_features (id INT AUTO_INCREMENT NOT NULL, product_id INT NOT NULL, feature_id INT NOT NULL, stripe_product_feature_id VARCHAR(255) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, INDEX IDX_7470B6844584665A (product_id), INDEX IDX_7470B68460E4B879 (feature_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE user_cards (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, cardId VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, brand VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, expMonth INT DEFAULT 0 NOT NULL, expYear INT DEFAULT 0 NOT NULL, funding VARCHAR(50) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, last4 VARCHAR(4) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, name VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, defaultCard TINYINT(1) DEFAULT 0 NOT NULL, INDEX IDX_E600A3A5A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE user_subscriptions (user_id INT NOT NULL, product_id INT NOT NULL, subscriptionId VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, subscriptionStatus VARCHAR(50) CHARACTER SET utf8mb4 DEFAULT \'incomplete\' NOT NULL COLLATE `utf8mb4_unicode_ci`, createdAt DATETIME NOT NULL, trialEndsAt DATETIME DEFAULT NULL, currentPeriodStart DATETIME DEFAULT NULL, currentPeriodEnd DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_EAF92751A76ED395 (user_id), INDEX IDX_EAF927514584665A (product_id), PRIMARY KEY(subscriptionId)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE prices ADD CONSTRAINT FK_E4CB6D594584665A FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE product_features ADD CONSTRAINT FK_7470B6844584665A FOREIGN KEY (product_id) REFERENCES products (id)');
        $this->addSql('ALTER TABLE product_features ADD CONSTRAINT FK_7470B68460E4B879 FOREIGN KEY (feature_id) REFERENCES features (id)');
        $this->addSql('ALTER TABLE user_cards ADD CONSTRAINT FK_E600A3A5A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_subscriptions ADD CONSTRAINT FK_EAF92751A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_subscriptions ADD CONSTRAINT FK_EAF927514584665A FOREIGN KEY (product_id) REFERENCES products (id)');
    }
}
