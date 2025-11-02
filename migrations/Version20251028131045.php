<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251028131045 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE order_change_log (id INT AUTO_INCREMENT NOT NULL, order_id INT NOT NULL, field VARCHAR(255) NOT NULL, old_value JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', new_value JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', changed_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', changed_by VARCHAR(255) DEFAULT NULL, note LONGTEXT DEFAULT NULL, INDEX idx_order_change_order (order_id), INDEX idx_order_change_field (field), INDEX idx_order_change_changed_at (changed_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE order_change_log ADD CONSTRAINT FK_EDC0F78D8D9F6D38 FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE order_change_log DROP FOREIGN KEY FK_EDC0F78D8D9F6D38');
        $this->addSql('DROP TABLE order_change_log');
    }
}
