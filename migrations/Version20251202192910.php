<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251202192910 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE payment_bundle__product_entitlement (product_id INT NOT NULL, entitlement_id INT NOT NULL, INDEX IDX_63972B944584665A (product_id), INDEX IDX_63972B9415FCF4DF (entitlement_id), PRIMARY KEY(product_id, entitlement_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE payment_bundle__product_entitlement ADD CONSTRAINT FK_63972B944584665A FOREIGN KEY (product_id) REFERENCES payment_bundle__product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE payment_bundle__product_entitlement ADD CONSTRAINT FK_63972B9415FCF4DF FOREIGN KEY (entitlement_id) REFERENCES payment_bundle__entitlement (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE payment_bundle__product_entitlement DROP FOREIGN KEY FK_63972B944584665A');
        $this->addSql('ALTER TABLE payment_bundle__product_entitlement DROP FOREIGN KEY FK_63972B9415FCF4DF');
        $this->addSql('DROP TABLE payment_bundle__product_entitlement');
    }
}
