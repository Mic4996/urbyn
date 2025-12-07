<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251207130653 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE user_console_logs (id INT AUTO_INCREMENT NOT NULL, user_console_id INT NOT NULL, action VARCHAR(255) NOT NULL, details LONGTEXT DEFAULT NULL, logged_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_1795E68DD59E1B73 (user_console_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user_consoles (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, password VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_D9B73E7DA76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE user_console_logs ADD CONSTRAINT FK_1795E68DD59E1B73 FOREIGN KEY (user_console_id) REFERENCES user_consoles (id)');
        $this->addSql('ALTER TABLE user_consoles ADD CONSTRAINT FK_D9B73E7DA76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE console_passwords DROP FOREIGN KEY FK_1B42A67A76ED395');
        $this->addSql('DROP TABLE console_passwords');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE console_passwords (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, password VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, UNIQUE INDEX UNIQ_1B42A67A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE console_passwords ADD CONSTRAINT FK_1B42A67A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE user_console_logs DROP FOREIGN KEY FK_1795E68DD59E1B73');
        $this->addSql('ALTER TABLE user_consoles DROP FOREIGN KEY FK_D9B73E7DA76ED395');
        $this->addSql('DROP TABLE user_console_logs');
        $this->addSql('DROP TABLE user_consoles');
    }
}
