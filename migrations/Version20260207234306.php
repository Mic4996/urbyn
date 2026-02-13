<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260207234306 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__payments CHANGE amount amount INT DEFAULT 0 NOT NULL, CHANGE platform_fee platform_fee INT DEFAULT 0 NOT NULL, CHANGE gateway_fee gateway_fee INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE payment_bundle__refunds CHANGE amount amount INT DEFAULT 0 NOT NULL, CHANGE attempts attempts INT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__payments CHANGE amount amount NUMERIC(10, 2) NOT NULL, CHANGE platform_fee platform_fee NUMERIC(10, 2) DEFAULT \'0.00\' NOT NULL, CHANGE gateway_fee gateway_fee NUMERIC(10, 2) DEFAULT \'0.00\' NOT NULL');
        $this->addSql('ALTER TABLE payment_bundle__refunds CHANGE amount amount NUMERIC(10, 2) NOT NULL, CHANGE attempts attempts INT NOT NULL');
    }
}
