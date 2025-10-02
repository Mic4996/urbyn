<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251001140621 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commercial__pix_account CHANGE pix_key_value pix_key_value VARBINARY(512) NOT NULL, CHANGE pix_account_holder pix_account_holder VARBINARY(512) NOT NULL, CHANGE pix_bank_name pix_bank_name VARBINARY(512) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commercial__pix_account CHANGE pix_key_value pix_key_value VARCHAR(255) NOT NULL, CHANGE pix_account_holder pix_account_holder VARCHAR(255) DEFAULT NULL, CHANGE pix_bank_name pix_bank_name VARCHAR(255) DEFAULT NULL');
    }
}
