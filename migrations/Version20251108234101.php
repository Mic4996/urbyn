<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251108234101 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE payment_bundle__price (id INT AUTO_INCREMENT NOT NULL, product_id INT DEFAULT NULL, stripe_id VARCHAR(255) DEFAULT NULL, currency VARCHAR(3) DEFAULT \'BRL\' NOT NULL, active TINYINT(1) DEFAULT 1 NOT NULL, tax_behavior VARCHAR(20) DEFAULT \'unspecified\' NOT NULL, unit_amount INT DEFAULT 0 NOT NULL, metadata JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', synced_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', sync_status VARCHAR(20) NOT NULL, recurring_interval VARCHAR(20) DEFAULT \'month\' NOT NULL, recurring_intervalCount INT NOT NULL, recurring_trialPeriodDays INT DEFAULT NULL, recurring_usageType VARCHAR(20) NOT NULL, UNIQUE INDEX UNIQ_FC6BE55D3F1B1098 (stripe_id), UNIQUE INDEX UNIQ_FC6BE55D4584665A (product_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE payment_bundle__product (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, description LONGTEXT DEFAULT NULL, active TINYINT(1) NOT NULL, stripe_id VARCHAR(100) DEFAULT NULL, metadata JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', synced_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', sync_status VARCHAR(20) NOT NULL, UNIQUE INDEX UNIQ_89A538523F1B1098 (stripe_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE payment_bundle__product_feature (id INT AUTO_INCREMENT NOT NULL, product_id INT NOT NULL, entitlement_id INT NOT NULL, stripe_id VARCHAR(255) DEFAULT NULL, metadata JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', sync_status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', synced_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_1237D92B3F1B1098 (stripe_id), INDEX IDX_1237D92B4584665A (product_id), INDEX IDX_1237D92B15FCF4DF (entitlement_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE payment_bundle__price ADD CONSTRAINT FK_FC6BE55D4584665A FOREIGN KEY (product_id) REFERENCES payment_bundle__product (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE payment_bundle__product_feature ADD CONSTRAINT FK_1237D92B4584665A FOREIGN KEY (product_id) REFERENCES payment_bundle__product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE payment_bundle__product_feature ADD CONSTRAINT FK_1237D92B15FCF4DF FOREIGN KEY (entitlement_id) REFERENCES payment_bundle__plan_entitlement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE payment_bundle__plan_entitlement ADD metadata JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', ADD sync_status VARCHAR(20) NOT NULL, ADD stripe_id VARCHAR(255) DEFAULT NULL, DROP product_id, DROP synced, CHANGE active active TINYINT(1) DEFAULT 1 NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CD2DEF5C3F1B1098 ON payment_bundle__plan_entitlement (stripe_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__price DROP FOREIGN KEY FK_FC6BE55D4584665A');
        $this->addSql('ALTER TABLE payment_bundle__product_feature DROP FOREIGN KEY FK_1237D92B4584665A');
        $this->addSql('ALTER TABLE payment_bundle__product_feature DROP FOREIGN KEY FK_1237D92B15FCF4DF');
        $this->addSql('DROP TABLE payment_bundle__price');
        $this->addSql('DROP TABLE payment_bundle__product');
        $this->addSql('DROP TABLE payment_bundle__product_feature');
        $this->addSql('DROP INDEX UNIQ_CD2DEF5C3F1B1098 ON payment_bundle__plan_entitlement');
        $this->addSql('ALTER TABLE payment_bundle__plan_entitlement ADD product_id VARCHAR(50) DEFAULT NULL, ADD synced TINYINT(1) DEFAULT 0 NOT NULL, DROP metadata, DROP sync_status, DROP stripe_id, CHANGE active active TINYINT(1) NOT NULL');
    }
}
