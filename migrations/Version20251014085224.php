<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251014085224 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking__orders DROP FOREIGN KEY FK_13A5A3F1EBF23851');
        $this->addSql('ALTER TABLE plugins_booking__orders DROP FOREIGN KEY FK_13A5A3F1A76ED395');
        $this->addSql('DROP INDEX IDX_13A5A3F1EBF23851 ON plugins_booking__orders');
        $this->addSql('ALTER TABLE plugins_booking__orders ADD customer_name VARCHAR(180) NOT NULL, ADD customer_phone VARCHAR(20) NOT NULL, ADD customer_email VARCHAR(180) NOT NULL, ADD delivery_address_text LONGTEXT DEFAULT NULL, DROP delivery_address_id, CHANGE user_id user_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE plugins_booking__orders ADD CONSTRAINT FK_13A5A3F1A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking__orders DROP FOREIGN KEY FK_13A5A3F1A76ED395');
        $this->addSql('ALTER TABLE plugins_booking__orders ADD delivery_address_id INT DEFAULT NULL, DROP customer_name, DROP customer_phone, DROP customer_email, DROP delivery_address_text, CHANGE user_id user_id INT NOT NULL');
        $this->addSql('ALTER TABLE plugins_booking__orders ADD CONSTRAINT FK_13A5A3F1EBF23851 FOREIGN KEY (delivery_address_id) REFERENCES user__addresses (id)');
        $this->addSql('ALTER TABLE plugins_booking__orders ADD CONSTRAINT FK_13A5A3F1A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('CREATE INDEX IDX_13A5A3F1EBF23851 ON plugins_booking__orders (delivery_address_id)');
    }
}
