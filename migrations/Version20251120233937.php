<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251120233937 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_CD2DEF5C77153098 ON payment_bundle__plan_entitlement');
        $this->addSql('ALTER TABLE payment_bundle__plan_entitlement CHANGE code lookup_key VARCHAR(100) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CD2DEF5C6F737907 ON payment_bundle__plan_entitlement (lookup_key)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_CD2DEF5C6F737907 ON payment_bundle__plan_entitlement');
        $this->addSql('ALTER TABLE payment_bundle__plan_entitlement CHANGE lookup_key code VARCHAR(100) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CD2DEF5C77153098 ON payment_bundle__plan_entitlement (code)');
    }
}
