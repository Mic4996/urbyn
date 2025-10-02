<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250929185826 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking__orders ADD delivery_address_id INT DEFAULT NULL, ADD delivery_type VARCHAR(30) NOT NULL, ADD payment_method VARCHAR(50) NOT NULL, ADD notes LONGTEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE plugins_booking__orders ADD CONSTRAINT FK_13A5A3F1EBF23851 FOREIGN KEY (delivery_address_id) REFERENCES user__addresses (id)');
        $this->addSql('CREATE INDEX IDX_13A5A3F1EBF23851 ON plugins_booking__orders (delivery_address_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking__orders DROP FOREIGN KEY FK_13A5A3F1EBF23851');
        $this->addSql('DROP INDEX IDX_13A5A3F1EBF23851 ON plugins_booking__orders');
        $this->addSql('ALTER TABLE plugins_booking__orders DROP delivery_address_id, DROP delivery_type, DROP payment_method, DROP notes');
    }
}
