<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250827225321 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE bundle_support__chat_presence (id INT AUTO_INCREMENT NOT NULL, ticket_id INT NOT NULL, user_last_seen_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', admin_last_seen_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_26A17B15700047D2 (ticket_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE bundle_support__support_messages (id INT AUTO_INCREMENT NOT NULL, ticket_id INT NOT NULL, author_id INT DEFAULT NULL, content LONGTEXT NOT NULL, telegramMessageId INT DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', isContentEdited TINYINT(1) DEFAULT 0 NOT NULL, INDEX IDX_B2580A3B700047D2 (ticket_id), INDEX IDX_B2580A3BF675F31B (author_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE bundle_support__support_tickets (id INT AUTO_INCREMENT NOT NULL, assigned_admin_id INT DEFAULT NULL, user_id INT NOT NULL, telegram_notification_id VARCHAR(255) DEFAULT NULL, subject VARCHAR(100) NOT NULL, status VARCHAR(255) NOT NULL, priority VARCHAR(255) NOT NULL, type VARCHAR(50) NOT NULL, modifiedAt DATETIME NOT NULL, createdAt DATETIME NOT NULL, claimed_via VARCHAR(50) DEFAULT NULL, INDEX IDX_890CE6719268419 (assigned_admin_id), INDEX IDX_890CE67A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE bundle_support__ticket_events (id INT AUTO_INCREMENT NOT NULL, ticket_id INT NOT NULL, event_type VARCHAR(50) NOT NULL, payload JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', created_at DATETIME NOT NULL, INDEX IDX_52315601700047D2 (ticket_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE commercial__accounts (id INT NOT NULL, logoPath VARCHAR(255) DEFAULT NULL, logoType VARCHAR(10) DEFAULT \'square\' NOT NULL, handle VARCHAR(20) NOT NULL, slogan VARCHAR(255) DEFAULT NULL, category VARCHAR(100) NOT NULL, subcategory VARCHAR(100) DEFAULT NULL, createdAt DATETIME NOT NULL, modifiedAt DATETIME NOT NULL, UNIQUE INDEX UNIQUE_HANDLE (handle), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE commercial__addresses (id INT AUTO_INCREMENT NOT NULL, commercial_account_id INT NOT NULL, name VARCHAR(80) NOT NULL, street VARCHAR(100) NOT NULL, number VARCHAR(10) DEFAULT NULL, neighborhood VARCHAR(100) NOT NULL, complement VARCHAR(100) DEFAULT NULL, city VARCHAR(100) NOT NULL, state VARCHAR(2) NOT NULL, postalCode VARCHAR(10) NOT NULL, coordsLat NUMERIC(10, 8) NOT NULL, coordsLng NUMERIC(10, 8) NOT NULL, modifiedAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', createdAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', isMainAddress TINYINT(1) DEFAULT 0 NOT NULL, INDEX IDX_388D670381B0ECB2 (commercial_account_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE commercial__contacts (id INT AUTO_INCREMENT NOT NULL, commercial_account_id INT NOT NULL, phone VARCHAR(20) NOT NULL, email VARCHAR(255) DEFAULT NULL, isPhoneWhatsapp TINYINT(1) DEFAULT 0 NOT NULL, createdAt DATETIME NOT NULL, modifiedAt DATETIME NOT NULL, UNIQUE INDEX UNIQ_1CE7250781B0ECB2 (commercial_account_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE commercial__daily_hours (id INT AUTO_INCREMENT NOT NULL, commercial_weekday_hour_id INT DEFAULT NULL, weekday VARCHAR(3) NOT NULL, isBusinessOpen TINYINT(1) NOT NULL, openingTime TIME NOT NULL, closingTime TIME NOT NULL, additionalOpeningTime TIME NOT NULL, additionalClosingTime TIME NOT NULL, isAdditionalTimeSaved TINYINT(1) NOT NULL, INDEX IDX_CE371C42207BA676 (commercial_weekday_hour_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE commercial__handle_history (id INT AUTO_INCREMENT NOT NULL, commercial_account_id INT NOT NULL, handle VARCHAR(20) NOT NULL, changedAt DATETIME NOT NULL, INDEX IDX_A5F408D581B0ECB2 (commercial_account_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE commercial__settings (id INT AUTO_INCREMENT NOT NULL, commercial_account_id INT NOT NULL, modifiedAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', createdAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', isActive TINYINT(1) DEFAULT 0 NOT NULL, absenceMessage VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_CAE290B181B0ECB2 (commercial_account_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE commercial__weekday_hours (id INT AUTO_INCREMENT NOT NULL, commercial_account_id INT NOT NULL, hourType VARCHAR(50) NOT NULL, createdAt DATETIME NOT NULL, modifiedAt DATETIME NOT NULL, UNIQUE INDEX UNIQ_970A3A5A81B0ECB2 (commercial_account_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE core__push_subscriptions (id INT AUTO_INCREMENT NOT NULL, user_id INT DEFAULT NULL, endpoint LONGTEXT NOT NULL, public_key VARCHAR(255) DEFAULT NULL, auth_token VARCHAR(255) DEFAULT NULL, INDEX IDX_9505C500A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE external_ids (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, provider VARCHAR(100) NOT NULL, identifier VARCHAR(255) NOT NULL, synced_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_D0F00950A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE feature__plugins (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, description VARCHAR(255) NOT NULL, identifier VARCHAR(255) NOT NULL, unitAmount INT DEFAULT 0 NOT NULL, isOverridden TINYINT(1) DEFAULT 0 NOT NULL, active TINYINT(1) DEFAULT 1 NOT NULL, features JSON NOT NULL COMMENT \'(DC2Type:json)\', type VARCHAR(255) NOT NULL, created DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_E120B833772E836A (identifier), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE feature__plugins__instalations (id INT AUTO_INCREMENT NOT NULL, profile_id INT NOT NULL, plugin_id INT NOT NULL, installedAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', lastPaymentAt DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_F5E130D7CCFA12B8 (profile_id), INDEX IDX_F5E130D7EC942BCF (plugin_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE features (id INT AUTO_INCREMENT NOT NULL, featureId VARCHAR(255) NOT NULL, lookupKey VARCHAR(80) NOT NULL, active TINYINT(1) DEFAULT 1 NOT NULL, name VARCHAR(255) NOT NULL, metadata JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE prices (id INT AUTO_INCREMENT NOT NULL, product_id INT DEFAULT NULL, priceId VARCHAR(255) NOT NULL, currency VARCHAR(3) DEFAULT \'brl\' NOT NULL, active TINYINT(1) DEFAULT 1 NOT NULL, taxBehavior VARCHAR(20) DEFAULT \'unspecified\' NOT NULL, unitAmount INT DEFAULT 0 NOT NULL, metadata JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', created DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', recurring_interval VARCHAR(20) DEFAULT \'month\' NOT NULL, recurring_intervalCount INT NOT NULL, recurring_trialPeriodDays INT DEFAULT NULL, recurring_usageType VARCHAR(20) NOT NULL, UNIQUE INDEX UNIQ_E4CB6D594584665A (product_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE product_features (id INT AUTO_INCREMENT NOT NULL, product_id INT NOT NULL, feature_id INT NOT NULL, stripe_product_feature_id VARCHAR(255) DEFAULT NULL, INDEX IDX_7470B6844584665A (product_id), INDEX IDX_7470B68460E4B879 (feature_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE products (id INT AUTO_INCREMENT NOT NULL, productId VARCHAR(255) NOT NULL, active TINYINT(1) DEFAULT 1 NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, metadata JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', taxCode VARCHAR(255) DEFAULT NULL, created DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', productProfileType VARCHAR(255) NOT NULL, UNIQUE INDEX productId_unique (productId), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user__addresses (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, street VARBINARY(512) NOT NULL, number VARBINARY(512) DEFAULT NULL, neighborhood VARBINARY(512) NOT NULL, complement VARBINARY(512) DEFAULT NULL, city VARCHAR(124) NOT NULL, state VARCHAR(2) NOT NULL, postalCode VARCHAR(10) NOT NULL, coordsLat VARBINARY(512) NOT NULL, coordsLng VARBINARY(512) NOT NULL, modifiedAt DATETIME NOT NULL, createdAt DATETIME NOT NULL, UNIQUE INDEX UNIQ_853112E7A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user__authentication_methods (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, method VARCHAR(255) NOT NULL, INDEX IDX_78FE0A89A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user__email_changes (id INT AUTO_INCREMENT NOT NULL, user_id INT DEFAULT NULL, oldEmail VARCHAR(255) NOT NULL, newEmail VARCHAR(255) NOT NULL, createdAt DATETIME NOT NULL, confirmedOldEmailAt DATETIME DEFAULT NULL, INDEX IDX_59354F85A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user__google_accounts (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, googleId VARCHAR(255) NOT NULL, email VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, pictureUrl VARCHAR(255) DEFAULT NULL, googleRefreshToken VARCHAR(255) DEFAULT NULL, linked_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_CE2359B5A76ED395 (user_id), UNIQUE INDEX unique_google_id (googleId), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user__preference (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, theme_dark TINYINT(1) NOT NULL, cookie_consent TINYINT(1) NOT NULL, UNIQUE INDEX UNIQ_973989BEA76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user__tokens (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, token VARCHAR(255) NOT NULL, createdAt DATETIME NOT NULL, expiresAt DATETIME NOT NULL, purpose VARCHAR(255) NOT NULL, INDEX IDX_B64E807A76ED395 (user_id), UNIQUE INDEX unique_token (token), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user_cards (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, cardId VARCHAR(255) NOT NULL, brand VARCHAR(255) NOT NULL, expMonth INT DEFAULT 0 NOT NULL, expYear INT DEFAULT 0 NOT NULL, funding VARCHAR(50) NOT NULL, last4 VARCHAR(4) NOT NULL, name VARCHAR(255) NOT NULL, defaultCard TINYINT(1) DEFAULT 0 NOT NULL, INDEX IDX_E600A3A5A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user_subscriptions (user_id INT NOT NULL, product_id INT NOT NULL, subscriptionId VARCHAR(255) NOT NULL, subscriptionStatus VARCHAR(50) DEFAULT \'incomplete\' NOT NULL, createdAt DATETIME NOT NULL, trialEndsAt DATETIME DEFAULT NULL, currentPeriodStart DATETIME DEFAULT NULL, currentPeriodEnd DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_EAF92751A76ED395 (user_id), INDEX IDX_EAF927514584665A (product_id), PRIMARY KEY(subscriptionId)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE users (id INT AUTO_INCREMENT NOT NULL, first_name VARCHAR(50) NOT NULL, last_name VARCHAR(100) NOT NULL, avatar_url VARCHAR(512) DEFAULT NULL, local_avatar_path VARCHAR(255) DEFAULT NULL, email VARCHAR(255) NOT NULL, phone VARCHAR(19) DEFAULT NULL, password VARCHAR(255) DEFAULT NULL, roles JSON NOT NULL COMMENT \'(DC2Type:json)\', email_status VARCHAR(255) DEFAULT \'unconfirmed\' NOT NULL, handle VARCHAR(20) NOT NULL, newsletter_subscription TINYINT(1) DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, modified_at DATETIME NOT NULL, UNIQUE INDEX UNIQUE_EMAIL (email), UNIQUE INDEX UNIQUE_HANDLE (handle), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE workspace_profiles (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, name VARCHAR(120) NOT NULL, profile_type VARCHAR(255) NOT NULL, INDEX IDX_1C3A6153A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', available_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', delivered_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_75EA56E0FB7336F0 (queue_name), INDEX IDX_75EA56E0E3BD61CE (available_at), INDEX IDX_75EA56E016BA31DB (delivered_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE bundle_support__chat_presence ADD CONSTRAINT FK_26A17B15700047D2 FOREIGN KEY (ticket_id) REFERENCES bundle_support__support_tickets (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE bundle_support__support_messages ADD CONSTRAINT FK_B2580A3B700047D2 FOREIGN KEY (ticket_id) REFERENCES bundle_support__support_tickets (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE bundle_support__support_messages ADD CONSTRAINT FK_B2580A3BF675F31B FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE bundle_support__support_tickets ADD CONSTRAINT FK_890CE6719268419 FOREIGN KEY (assigned_admin_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE bundle_support__support_tickets ADD CONSTRAINT FK_890CE67A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE bundle_support__ticket_events ADD CONSTRAINT FK_52315601700047D2 FOREIGN KEY (ticket_id) REFERENCES bundle_support__support_tickets (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commercial__accounts ADD CONSTRAINT FK_E56FAED8BF396750 FOREIGN KEY (id) REFERENCES workspace_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commercial__addresses ADD CONSTRAINT FK_388D670381B0ECB2 FOREIGN KEY (commercial_account_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commercial__contacts ADD CONSTRAINT FK_1CE7250781B0ECB2 FOREIGN KEY (commercial_account_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commercial__daily_hours ADD CONSTRAINT FK_CE371C42207BA676 FOREIGN KEY (commercial_weekday_hour_id) REFERENCES commercial__weekday_hours (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commercial__handle_history ADD CONSTRAINT FK_A5F408D581B0ECB2 FOREIGN KEY (commercial_account_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commercial__settings ADD CONSTRAINT FK_CAE290B181B0ECB2 FOREIGN KEY (commercial_account_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commercial__weekday_hours ADD CONSTRAINT FK_970A3A5A81B0ECB2 FOREIGN KEY (commercial_account_id) REFERENCES commercial__accounts (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE core__push_subscriptions ADD CONSTRAINT FK_9505C500A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE external_ids ADD CONSTRAINT FK_D0F00950A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE feature__plugins__instalations ADD CONSTRAINT FK_F5E130D7CCFA12B8 FOREIGN KEY (profile_id) REFERENCES workspace_profiles (id)');
        $this->addSql('ALTER TABLE feature__plugins__instalations ADD CONSTRAINT FK_F5E130D7EC942BCF FOREIGN KEY (plugin_id) REFERENCES feature__plugins (id)');
        $this->addSql('ALTER TABLE prices ADD CONSTRAINT FK_E4CB6D594584665A FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE product_features ADD CONSTRAINT FK_7470B6844584665A FOREIGN KEY (product_id) REFERENCES products (id)');
        $this->addSql('ALTER TABLE product_features ADD CONSTRAINT FK_7470B68460E4B879 FOREIGN KEY (feature_id) REFERENCES features (id)');
        $this->addSql('ALTER TABLE user__addresses ADD CONSTRAINT FK_853112E7A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE user__authentication_methods ADD CONSTRAINT FK_78FE0A89A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user__email_changes ADD CONSTRAINT FK_59354F85A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user__google_accounts ADD CONSTRAINT FK_CE2359B5A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user__preference ADD CONSTRAINT FK_973989BEA76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE user__tokens ADD CONSTRAINT FK_B64E807A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_cards ADD CONSTRAINT FK_E600A3A5A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_subscriptions ADD CONSTRAINT FK_EAF92751A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_subscriptions ADD CONSTRAINT FK_EAF927514584665A FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE workspace_profiles ADD CONSTRAINT FK_1C3A6153A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE bundle_support__chat_presence DROP FOREIGN KEY FK_26A17B15700047D2');
        $this->addSql('ALTER TABLE bundle_support__support_messages DROP FOREIGN KEY FK_B2580A3B700047D2');
        $this->addSql('ALTER TABLE bundle_support__support_messages DROP FOREIGN KEY FK_B2580A3BF675F31B');
        $this->addSql('ALTER TABLE bundle_support__support_tickets DROP FOREIGN KEY FK_890CE6719268419');
        $this->addSql('ALTER TABLE bundle_support__support_tickets DROP FOREIGN KEY FK_890CE67A76ED395');
        $this->addSql('ALTER TABLE bundle_support__ticket_events DROP FOREIGN KEY FK_52315601700047D2');
        $this->addSql('ALTER TABLE commercial__accounts DROP FOREIGN KEY FK_E56FAED8BF396750');
        $this->addSql('ALTER TABLE commercial__addresses DROP FOREIGN KEY FK_388D670381B0ECB2');
        $this->addSql('ALTER TABLE commercial__contacts DROP FOREIGN KEY FK_1CE7250781B0ECB2');
        $this->addSql('ALTER TABLE commercial__daily_hours DROP FOREIGN KEY FK_CE371C42207BA676');
        $this->addSql('ALTER TABLE commercial__handle_history DROP FOREIGN KEY FK_A5F408D581B0ECB2');
        $this->addSql('ALTER TABLE commercial__settings DROP FOREIGN KEY FK_CAE290B181B0ECB2');
        $this->addSql('ALTER TABLE commercial__weekday_hours DROP FOREIGN KEY FK_970A3A5A81B0ECB2');
        $this->addSql('ALTER TABLE core__push_subscriptions DROP FOREIGN KEY FK_9505C500A76ED395');
        $this->addSql('ALTER TABLE external_ids DROP FOREIGN KEY FK_D0F00950A76ED395');
        $this->addSql('ALTER TABLE feature__plugins__instalations DROP FOREIGN KEY FK_F5E130D7CCFA12B8');
        $this->addSql('ALTER TABLE feature__plugins__instalations DROP FOREIGN KEY FK_F5E130D7EC942BCF');
        $this->addSql('ALTER TABLE prices DROP FOREIGN KEY FK_E4CB6D594584665A');
        $this->addSql('ALTER TABLE product_features DROP FOREIGN KEY FK_7470B6844584665A');
        $this->addSql('ALTER TABLE product_features DROP FOREIGN KEY FK_7470B68460E4B879');
        $this->addSql('ALTER TABLE user__addresses DROP FOREIGN KEY FK_853112E7A76ED395');
        $this->addSql('ALTER TABLE user__authentication_methods DROP FOREIGN KEY FK_78FE0A89A76ED395');
        $this->addSql('ALTER TABLE user__email_changes DROP FOREIGN KEY FK_59354F85A76ED395');
        $this->addSql('ALTER TABLE user__google_accounts DROP FOREIGN KEY FK_CE2359B5A76ED395');
        $this->addSql('ALTER TABLE user__preference DROP FOREIGN KEY FK_973989BEA76ED395');
        $this->addSql('ALTER TABLE user__tokens DROP FOREIGN KEY FK_B64E807A76ED395');
        $this->addSql('ALTER TABLE user_cards DROP FOREIGN KEY FK_E600A3A5A76ED395');
        $this->addSql('ALTER TABLE user_subscriptions DROP FOREIGN KEY FK_EAF92751A76ED395');
        $this->addSql('ALTER TABLE user_subscriptions DROP FOREIGN KEY FK_EAF927514584665A');
        $this->addSql('ALTER TABLE workspace_profiles DROP FOREIGN KEY FK_1C3A6153A76ED395');
        $this->addSql('DROP TABLE bundle_support__chat_presence');
        $this->addSql('DROP TABLE bundle_support__support_messages');
        $this->addSql('DROP TABLE bundle_support__support_tickets');
        $this->addSql('DROP TABLE bundle_support__ticket_events');
        $this->addSql('DROP TABLE commercial__accounts');
        $this->addSql('DROP TABLE commercial__addresses');
        $this->addSql('DROP TABLE commercial__contacts');
        $this->addSql('DROP TABLE commercial__daily_hours');
        $this->addSql('DROP TABLE commercial__handle_history');
        $this->addSql('DROP TABLE commercial__settings');
        $this->addSql('DROP TABLE commercial__weekday_hours');
        $this->addSql('DROP TABLE core__push_subscriptions');
        $this->addSql('DROP TABLE external_ids');
        $this->addSql('DROP TABLE feature__plugins');
        $this->addSql('DROP TABLE feature__plugins__instalations');
        $this->addSql('DROP TABLE features');
        $this->addSql('DROP TABLE prices');
        $this->addSql('DROP TABLE product_features');
        $this->addSql('DROP TABLE products');
        $this->addSql('DROP TABLE user__addresses');
        $this->addSql('DROP TABLE user__authentication_methods');
        $this->addSql('DROP TABLE user__email_changes');
        $this->addSql('DROP TABLE user__google_accounts');
        $this->addSql('DROP TABLE user__preference');
        $this->addSql('DROP TABLE user__tokens');
        $this->addSql('DROP TABLE user_cards');
        $this->addSql('DROP TABLE user_subscriptions');
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE workspace_profiles');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
