<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250818022127 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commercial__settings DROP FOREIGN KEY FK_CAE290B1CCFA12B8');
        $this->addSql('DROP INDEX UNIQ_CAE290B1CCFA12B8 ON commercial__settings');
        $this->addSql('ALTER TABLE commercial__settings CHANGE profile_id commercial_account_id INT NOT NULL');
        $this->addSql('ALTER TABLE commercial__settings ADD CONSTRAINT FK_CAE290B181B0ECB2 FOREIGN KEY (commercial_account_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CAE290B181B0ECB2 ON commercial__settings (commercial_account_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commercial__settings DROP FOREIGN KEY FK_CAE290B181B0ECB2');
        $this->addSql('DROP INDEX UNIQ_CAE290B181B0ECB2 ON commercial__settings');
        $this->addSql('ALTER TABLE commercial__settings CHANGE commercial_account_id profile_id INT NOT NULL');
        $this->addSql('ALTER TABLE commercial__settings ADD CONSTRAINT FK_CAE290B1CCFA12B8 FOREIGN KEY (profile_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CAE290B1CCFA12B8 ON commercial__settings (profile_id)');
    }
}
