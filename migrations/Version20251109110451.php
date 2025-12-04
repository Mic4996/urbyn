<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251109110451 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__plan_entitlement ADD last_sync_direction VARCHAR(10) DEFAULT NULL, ADD last_sync_hash VARCHAR(64) DEFAULT NULL, ADD last_synced_by VARCHAR(100) DEFAULT NULL, ADD last_sync_payload JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', ADD auto_sync_enabled TINYINT(1) DEFAULT 1 NOT NULL');
        $this->addSql('ALTER TABLE payment_bundle__price ADD last_sync_direction VARCHAR(10) DEFAULT NULL, ADD last_sync_hash VARCHAR(64) DEFAULT NULL, ADD last_synced_by VARCHAR(100) DEFAULT NULL, ADD last_sync_payload JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', ADD auto_sync_enabled TINYINT(1) DEFAULT 1 NOT NULL');
        $this->addSql('ALTER TABLE payment_bundle__product ADD last_sync_direction VARCHAR(10) DEFAULT NULL, ADD last_sync_hash VARCHAR(64) DEFAULT NULL, ADD last_synced_by VARCHAR(100) DEFAULT NULL, ADD last_sync_payload JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', ADD auto_sync_enabled TINYINT(1) DEFAULT 1 NOT NULL, CHANGE stripe_id stripe_id VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE payment_bundle__product_feature ADD last_sync_direction VARCHAR(10) DEFAULT NULL, ADD last_sync_hash VARCHAR(64) DEFAULT NULL, ADD last_synced_by VARCHAR(100) DEFAULT NULL, ADD last_sync_payload JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', ADD auto_sync_enabled TINYINT(1) DEFAULT 1 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__plan_entitlement DROP last_sync_direction, DROP last_sync_hash, DROP last_synced_by, DROP last_sync_payload, DROP auto_sync_enabled');
        $this->addSql('ALTER TABLE payment_bundle__price DROP last_sync_direction, DROP last_sync_hash, DROP last_synced_by, DROP last_sync_payload, DROP auto_sync_enabled');
        $this->addSql('ALTER TABLE payment_bundle__product DROP last_sync_direction, DROP last_sync_hash, DROP last_synced_by, DROP last_sync_payload, DROP auto_sync_enabled, CHANGE stripe_id stripe_id VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE payment_bundle__product_feature DROP last_sync_direction, DROP last_sync_hash, DROP last_synced_by, DROP last_sync_payload, DROP auto_sync_enabled');
    }
}
