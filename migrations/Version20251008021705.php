<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251008021705 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__stripe_connect_account DROP FOREIGN KEY FK_5CF99585A76ED395');
        $this->addSql('DROP INDEX IDX_5CF99585A76ED395 ON payment_bundle__stripe_connect_account');
        $this->addSql('ALTER TABLE payment_bundle__stripe_connect_account CHANGE user_id profile_id INT NOT NULL');
        $this->addSql('ALTER TABLE payment_bundle__stripe_connect_account ADD CONSTRAINT FK_5CF99585CCFA12B8 FOREIGN KEY (profile_id) REFERENCES workspace_profiles (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_5CF99585CCFA12B8 ON payment_bundle__stripe_connect_account (profile_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__stripe_connect_account DROP FOREIGN KEY FK_5CF99585CCFA12B8');
        $this->addSql('DROP INDEX IDX_5CF99585CCFA12B8 ON payment_bundle__stripe_connect_account');
        $this->addSql('ALTER TABLE payment_bundle__stripe_connect_account CHANGE profile_id user_id INT NOT NULL');
        $this->addSql('ALTER TABLE payment_bundle__stripe_connect_account ADD CONSTRAINT FK_5CF99585A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_5CF99585A76ED395 ON payment_bundle__stripe_connect_account (user_id)');
    }
}
