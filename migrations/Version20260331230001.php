<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260331230001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds slug column to booking__items with safe data migration for existing records.';
    }

    public function up(Schema $schema): void
    {
        // 1. Cria a coluna permitindo NULL temporariamente
        $this->addSql('ALTER TABLE booking__items ADD slug VARCHAR(255) DEFAULT NULL');

        // 2. Popula os itens existentes gerando um slug básico a partir do nome
        // Substitui espaços por hífens e converte para minúsculo via SQL
        $this->addSql("UPDATE booking__items SET slug = LOWER(REPLACE(name, ' ', '-')) WHERE slug IS NULL");

        // 3. Opcional: Garante que slugs vazios (casos raros) recebam o ID para evitar duplicatas no passo UNIQUE
        $this->addSql("UPDATE booking__items SET slug = CONCAT(slug, '-', id) WHERE slug IN (SELECT s.slug FROM (SELECT slug FROM booking__items GROUP BY slug HAVING COUNT(*) > 1) AS s)");

        // 4. Agora aplica as restrições de NOT NULL e UNIQUE com segurança
        $this->addSql('ALTER TABLE booking__items MODIFY slug VARCHAR(255) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_D0BC3E2F989D9B62 ON booking__items (slug)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_D0BC3E2F989D9B62 ON booking__items');
        $this->addSql('ALTER TABLE booking__items DROP slug');
    }
}