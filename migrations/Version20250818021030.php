<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250818021030 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commercial__addresses DROP FOREIGN KEY FK_388D6703CCFA12B8');
        $this->addSql('DROP INDEX IDX_388D6703CCFA12B8 ON commercial__addresses');
        $this->addSql('ALTER TABLE commercial__addresses CHANGE profile_id commercial_account_id INT NOT NULL');
        $this->addSql('ALTER TABLE commercial__addresses ADD CONSTRAINT FK_388D670381B0ECB2 FOREIGN KEY (commercial_account_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_388D670381B0ECB2 ON commercial__addresses (commercial_account_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commercial__addresses DROP FOREIGN KEY FK_388D670381B0ECB2');
        $this->addSql('DROP INDEX IDX_388D670381B0ECB2 ON commercial__addresses');
        $this->addSql('ALTER TABLE commercial__addresses CHANGE commercial_account_id profile_id INT NOT NULL');
        $this->addSql('ALTER TABLE commercial__addresses ADD CONSTRAINT FK_388D6703CCFA12B8 FOREIGN KEY (profile_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_388D6703CCFA12B8 ON commercial__addresses (profile_id)');
    }
}
