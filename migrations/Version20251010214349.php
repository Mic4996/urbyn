<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251010214349 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE payment_bundle__payment_method_setting (id INT AUTO_INCREMENT NOT NULL, profile_id INT NOT NULL, enable_online_payment TINYINT(1) DEFAULT 0 NOT NULL, enable_manual_pix TINYINT(1) DEFAULT 0 NOT NULL, enable_cash_on_delivery TINYINT(1) DEFAULT 0 NOT NULL, UNIQUE INDEX UNIQ_BC9B35D1CCFA12B8 (profile_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE payment_bundle__payment_method_setting ADD CONSTRAINT FK_BC9B35D1CCFA12B8 FOREIGN KEY (profile_id) REFERENCES workspace_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE payment_bundle__stripe_connect_account DROP INDEX IDX_5CF99585CCFA12B8, ADD UNIQUE INDEX UNIQ_5CF99585CCFA12B8 (profile_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__payment_method_setting DROP FOREIGN KEY FK_BC9B35D1CCFA12B8');
        $this->addSql('DROP TABLE payment_bundle__payment_method_setting');
        $this->addSql('ALTER TABLE payment_bundle__stripe_connect_account DROP INDEX UNIQ_5CF99585CCFA12B8, ADD INDEX IDX_5CF99585CCFA12B8 (profile_id)');
    }
}
