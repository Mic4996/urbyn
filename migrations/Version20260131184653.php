<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260131184653 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commercial__settings DROP FOREIGN KEY FK_CAE290B181B0ECB2');
        $this->addSql('DROP TABLE commercial__settings');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE commercial__settings (id INT AUTO_INCREMENT NOT NULL, commercial_account_id INT NOT NULL, modifiedAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', createdAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', isActive TINYINT(1) DEFAULT 0 NOT NULL, absenceMessage VARCHAR(255) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, UNIQUE INDEX UNIQ_CAE290B181B0ECB2 (commercial_account_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE commercial__settings ADD CONSTRAINT FK_CAE290B181B0ECB2 FOREIGN KEY (commercial_account_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
    }
}
