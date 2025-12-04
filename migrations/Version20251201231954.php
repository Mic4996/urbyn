<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251201231954 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE payment_bundle__entitlement (id INT AUTO_INCREMENT NOT NULL, lookup_key VARCHAR(100) NOT NULL, name VARCHAR(150) NOT NULL, description VARCHAR(255) DEFAULT NULL, type VARCHAR(50) NOT NULL, value JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', active TINYINT(1) DEFAULT 1 NOT NULL, archived TINYINT(1) DEFAULT 0 NOT NULL, metadata JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', stripe_id VARCHAR(255) DEFAULT NULL, sync_status VARCHAR(20) NOT NULL, synced_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', last_sync_direction VARCHAR(10) DEFAULT NULL, last_sync_hash VARCHAR(64) DEFAULT NULL, last_synced_by VARCHAR(100) DEFAULT NULL, last_sync_payload JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', auto_sync_enabled TINYINT(1) DEFAULT 1 NOT NULL, UNIQUE INDEX UNIQ_5B68CDED3F1B1098 (stripe_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE payment_bundle__product_feature DROP FOREIGN KEY FK_1237D92B4584665A');
        $this->addSql('ALTER TABLE payment_bundle__product_feature DROP FOREIGN KEY FK_1237D92B15FCF4DF');
        $this->addSql('DROP TABLE payment_bundle__plan_entitlement');
        $this->addSql('DROP TABLE payment_bundle__product_feature');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE payment_bundle__plan_entitlement (id INT AUTO_INCREMENT NOT NULL, lookup_key VARCHAR(100) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, name VARCHAR(150) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, description VARCHAR(255) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, type VARCHAR(50) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, value JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', synced_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', active TINYINT(1) DEFAULT 1 NOT NULL, metadata JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', sync_status VARCHAR(20) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, stripe_id VARCHAR(255) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, last_sync_direction VARCHAR(10) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, last_sync_hash VARCHAR(64) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, last_synced_by VARCHAR(100) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, last_sync_payload JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', auto_sync_enabled TINYINT(1) DEFAULT 1 NOT NULL, archived TINYINT(1) DEFAULT 0 NOT NULL, UNIQUE INDEX UNIQ_CD2DEF5C3F1B1098 (stripe_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE payment_bundle__product_feature (id INT AUTO_INCREMENT NOT NULL, product_id INT NOT NULL, entitlement_id INT NOT NULL, stripe_id VARCHAR(255) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, metadata JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', sync_status VARCHAR(20) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', synced_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', last_sync_direction VARCHAR(10) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, last_sync_hash VARCHAR(64) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, last_synced_by VARCHAR(100) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, last_sync_payload JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', auto_sync_enabled TINYINT(1) DEFAULT 1 NOT NULL, INDEX IDX_1237D92B15FCF4DF (entitlement_id), UNIQUE INDEX UNIQ_1237D92B3F1B1098 (stripe_id), INDEX IDX_1237D92B4584665A (product_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE payment_bundle__product_feature ADD CONSTRAINT FK_1237D92B4584665A FOREIGN KEY (product_id) REFERENCES payment_bundle__product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE payment_bundle__product_feature ADD CONSTRAINT FK_1237D92B15FCF4DF FOREIGN KEY (entitlement_id) REFERENCES payment_bundle__plan_entitlement (id) ON DELETE CASCADE');
        $this->addSql('DROP TABLE payment_bundle__entitlement');
    }
}
