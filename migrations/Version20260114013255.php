<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260114013255 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__payments ADD platform_fee NUMERIC(10, 2) DEFAULT \'0.00\' NOT NULL, ADD gateway_fee NUMERIC(10, 2) DEFAULT \'0.00\' NOT NULL, ADD requires_fee_collection TINYINT(1) DEFAULT 0 NOT NULL, ADD fee_collection_status VARCHAR(20) DEFAULT \'not_applicable\' NOT NULL, ADD gateway_fee_description VARCHAR(255) DEFAULT NULL, ADD method_type VARCHAR(20) DEFAULT \'unknown\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__payments DROP platform_fee, DROP gateway_fee, DROP requires_fee_collection, DROP fee_collection_status, DROP gateway_fee_description, DROP method_type');
    }
}
