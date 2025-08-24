<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250823132653 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE feature__plugins ADD identifier VARCHAR(255) NOT NULL, ADD isOverridden TINYINT(1) DEFAULT 0 NOT NULL, ADD features JSON NOT NULL COMMENT \'(DC2Type:json)\', ADD type VARCHAR(255) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_E120B833772E836A ON feature__plugins (identifier)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_E120B833772E836A ON feature__plugins');
        $this->addSql('ALTER TABLE feature__plugins DROP identifier, DROP isOverridden, DROP features, DROP type');
    }
}
