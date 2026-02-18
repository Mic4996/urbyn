<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260215234817 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__payments DROP FOREIGN KEY FK_488A9B838D9F6D38');
        $this->addSql('DROP INDEX IDX_488A9B838D9F6D38 ON payment_bundle__payments');
        $this->addSql('ALTER TABLE payment_bundle__payments DROP order_id');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__payments ADD order_id INT NOT NULL');
        $this->addSql('ALTER TABLE payment_bundle__payments ADD CONSTRAINT FK_488A9B838D9F6D38 FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_488A9B838D9F6D38 ON payment_bundle__payments (order_id)');
    }
}
