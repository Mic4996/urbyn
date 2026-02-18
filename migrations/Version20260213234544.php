<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260213234544 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__payments ADD user_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE payment_bundle__payments ADD CONSTRAINT FK_488A9B83A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_488A9B83A76ED395 ON payment_bundle__payments (user_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__payments DROP FOREIGN KEY FK_488A9B83A76ED395');
        $this->addSql('DROP INDEX IDX_488A9B83A76ED395 ON payment_bundle__payments');
        $this->addSql('ALTER TABLE payment_bundle__payments DROP user_id');
    }
}
