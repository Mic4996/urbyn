<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260329172713 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE booking__orders DROP FOREIGN KEY FK_46A25F4DCC3C66FC');
        $this->addSql('ALTER TABLE booking__orders CHANGE catalog_id catalog_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE booking__orders ADD CONSTRAINT FK_46A25F4DCC3C66FC FOREIGN KEY (catalog_id) REFERENCES booking__catalog (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE booking__orders DROP FOREIGN KEY FK_46A25F4DCC3C66FC');
        $this->addSql('ALTER TABLE booking__orders CHANGE catalog_id catalog_id INT NOT NULL');
        $this->addSql('ALTER TABLE booking__orders ADD CONSTRAINT FK_46A25F4DCC3C66FC FOREIGN KEY (catalog_id) REFERENCES booking__catalog (id)');
    }
}
