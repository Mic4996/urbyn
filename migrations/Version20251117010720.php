<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251117010720 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__product ADD default_price_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE payment_bundle__product ADD CONSTRAINT FK_89A53852D050F7A9 FOREIGN KEY (default_price_id) REFERENCES payment_bundle__price (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_89A53852D050F7A9 ON payment_bundle__product (default_price_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__product DROP FOREIGN KEY FK_89A53852D050F7A9');
        $this->addSql('DROP INDEX IDX_89A53852D050F7A9 ON payment_bundle__product');
        $this->addSql('ALTER TABLE payment_bundle__product DROP default_price_id');
    }
}
