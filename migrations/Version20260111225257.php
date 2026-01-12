<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260111225257 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE orders DROP gateway');
        $this->addSql('ALTER TABLE payment_bundle__payment_method_setting DROP default_online_payment_gateway');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE orders ADD gateway VARCHAR(50) DEFAULT NULL');
        $this->addSql('ALTER TABLE payment_bundle__payment_method_setting ADD default_online_payment_gateway VARCHAR(50) DEFAULT NULL');
    }
}
