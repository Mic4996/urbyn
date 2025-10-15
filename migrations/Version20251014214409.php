<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251014214409 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE orders (id INT AUTO_INCREMENT NOT NULL, user_id INT DEFAULT NULL, order_status VARCHAR(50) DEFAULT \'draft\' NOT NULL, customer_name VARCHAR(180) NOT NULL, customer_phone VARCHAR(20) NOT NULL, customer_email VARCHAR(180) NOT NULL, delivery_type VARCHAR(30) NOT NULL, payment_method VARCHAR(50) NOT NULL, delivery_address_text LONGTEXT DEFAULT NULL, notes LONGTEXT DEFAULT NULL, delivery_type_fee NUMERIC(8, 2) DEFAULT \'0.00\' NOT NULL, subtotal NUMERIC(8, 2) DEFAULT \'0.00\' NOT NULL, total NUMERIC(8, 2) DEFAULT \'0.00\' NOT NULL, items_count INT DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, order_type VARCHAR(255) NOT NULL, INDEX IDX_E52FFDEEA76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE orders ADD CONSTRAINT FK_E52FFDEEA76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE plugins_booking__orders DROP FOREIGN KEY FK_13A5A3F1A76ED395');
        $this->addSql('DROP INDEX IDX_13A5A3F1A76ED395 ON plugins_booking__orders');
        $this->addSql('ALTER TABLE plugins_booking__orders DROP user_id, DROP status, DROP created_at, DROP updated_at, DROP delivery_type, DROP payment_method, DROP notes, DROP customer_name, DROP customer_phone, DROP customer_email, DROP delivery_address_text, CHANGE id id INT NOT NULL');
        $this->addSql('ALTER TABLE plugins_booking__orders ADD CONSTRAINT FK_13A5A3F1BF396750 FOREIGN KEY (id) REFERENCES orders (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugins_booking__orders DROP FOREIGN KEY FK_13A5A3F1BF396750');
        $this->addSql('ALTER TABLE orders DROP FOREIGN KEY FK_E52FFDEEA76ED395');
        $this->addSql('DROP TABLE orders');
        $this->addSql('ALTER TABLE plugins_booking__orders ADD user_id INT DEFAULT NULL, ADD status VARCHAR(50) DEFAULT \'draft\' NOT NULL, ADD created_at DATETIME NOT NULL, ADD updated_at DATETIME NOT NULL, ADD delivery_type VARCHAR(30) NOT NULL, ADD payment_method VARCHAR(50) NOT NULL, ADD notes LONGTEXT DEFAULT NULL, ADD customer_name VARCHAR(180) NOT NULL, ADD customer_phone VARCHAR(20) NOT NULL, ADD customer_email VARCHAR(180) NOT NULL, ADD delivery_address_text LONGTEXT DEFAULT NULL, CHANGE id id INT AUTO_INCREMENT NOT NULL');
        $this->addSql('ALTER TABLE plugins_booking__orders ADD CONSTRAINT FK_13A5A3F1A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_13A5A3F1A76ED395 ON plugins_booking__orders (user_id)');
    }
}
