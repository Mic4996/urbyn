<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260330005007 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE booking__categories (id INT AUTO_INCREMENT NOT NULL, catalog_id INT NOT NULL, parent_id INT DEFAULT NULL, name VARCHAR(50) NOT NULL, icon_path VARCHAR(255) DEFAULT NULL, banner_path VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_7E236DD9CC3C66FC (catalog_id), INDEX IDX_7E236DD9727ACA70 (parent_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE booking__categories ADD CONSTRAINT FK_7E236DD9CC3C66FC FOREIGN KEY (catalog_id) REFERENCES booking__catalog (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking__categories ADD CONSTRAINT FK_7E236DD9727ACA70 FOREIGN KEY (parent_id) REFERENCES booking__categories (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking__items ADD category_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE booking__items ADD CONSTRAINT FK_D0BC3E2F12469DE2 FOREIGN KEY (category_id) REFERENCES booking__categories (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_D0BC3E2F12469DE2 ON booking__items (category_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE booking__items DROP FOREIGN KEY FK_D0BC3E2F12469DE2');
        $this->addSql('ALTER TABLE booking__categories DROP FOREIGN KEY FK_7E236DD9CC3C66FC');
        $this->addSql('ALTER TABLE booking__categories DROP FOREIGN KEY FK_7E236DD9727ACA70');
        $this->addSql('DROP TABLE booking__categories');
        $this->addSql('DROP INDEX IDX_D0BC3E2F12469DE2 ON booking__items');
        $this->addSql('ALTER TABLE booking__items DROP category_id');
    }
}
