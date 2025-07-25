<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250725011500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE features (id INT AUTO_INCREMENT NOT NULL, featureId VARCHAR(255) NOT NULL, lookupKey VARCHAR(80) NOT NULL, active TINYINT(1) DEFAULT 1 NOT NULL, name VARCHAR(255) NOT NULL, metadata JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE prices (id INT AUTO_INCREMENT NOT NULL, product_id INT DEFAULT NULL, priceId VARCHAR(255) NOT NULL, currency VARCHAR(3) DEFAULT \'brl\' NOT NULL, active TINYINT(1) DEFAULT 1 NOT NULL, taxBehavior VARCHAR(20) DEFAULT \'unspecified\' NOT NULL, unitAmount INT DEFAULT 0 NOT NULL, metadata JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', created DATETIME NOT NULL, updated DATETIME NOT NULL, recurring_interval VARCHAR(20) DEFAULT \'month\' NOT NULL, recurring_intervalCount INT NOT NULL, recurring_trialPeriodDays INT DEFAULT NULL, recurring_usageType VARCHAR(20) NOT NULL, UNIQUE INDEX UNIQ_E4CB6D594584665A (product_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE product_features (id INT AUTO_INCREMENT NOT NULL, product_id INT NOT NULL, feature_id INT NOT NULL, stripe_product_feature_id VARCHAR(255) DEFAULT NULL, INDEX IDX_7470B6844584665A (product_id), INDEX IDX_7470B68460E4B879 (feature_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE products (id INT AUTO_INCREMENT NOT NULL, productId VARCHAR(255) NOT NULL, active TINYINT(1) DEFAULT 1 NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, metadata JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', taxCode VARCHAR(255) DEFAULT NULL, created DATETIME NOT NULL, updated DATETIME NOT NULL, productProfileType VARCHAR(255) NOT NULL, UNIQUE INDEX productId_unique (productId), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE prices ADD CONSTRAINT FK_E4CB6D594584665A FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE product_features ADD CONSTRAINT FK_7470B6844584665A FOREIGN KEY (product_id) REFERENCES products (id)');
        $this->addSql('ALTER TABLE product_features ADD CONSTRAINT FK_7470B68460E4B879 FOREIGN KEY (feature_id) REFERENCES features (id)');
        $this->addSql('DROP INDEX uniq_ce2359b544ca4c68 ON user__google_accounts');
        $this->addSql('CREATE UNIQUE INDEX unique_google_id ON user__google_accounts (googleId)');
        $this->addSql('DROP INDEX uniq_b64e8075f37a13b ON user__tokens');
        $this->addSql('CREATE UNIQUE INDEX unique_token ON user__tokens (token)');
        $this->addSql('DROP INDEX uniq_1483a5e9e7927c74 ON users');
        $this->addSql('CREATE UNIQUE INDEX UNIQUE_EMAIL ON users (email)');
        $this->addSql('DROP INDEX uniq_1483a5e9918020d9 ON users');
        $this->addSql('CREATE UNIQUE INDEX UNIQUE_HANDLE ON users (handle)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE prices DROP FOREIGN KEY FK_E4CB6D594584665A');
        $this->addSql('ALTER TABLE product_features DROP FOREIGN KEY FK_7470B6844584665A');
        $this->addSql('ALTER TABLE product_features DROP FOREIGN KEY FK_7470B68460E4B879');
        $this->addSql('DROP TABLE features');
        $this->addSql('DROP TABLE prices');
        $this->addSql('DROP TABLE product_features');
        $this->addSql('DROP TABLE products');
        $this->addSql('DROP INDEX unique_handle ON users');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1483A5E9918020D9 ON users (handle)');
        $this->addSql('DROP INDEX unique_email ON users');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1483A5E9E7927C74 ON users (email)');
        $this->addSql('DROP INDEX unique_google_id ON user__google_accounts');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CE2359B544CA4C68 ON user__google_accounts (googleId)');
        $this->addSql('DROP INDEX unique_token ON user__tokens');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_B64E8075F37A13B ON user__tokens (token)');
    }
}
