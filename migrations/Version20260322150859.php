<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260322150859 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE booking (id INT AUTO_INCREMENT NOT NULL, workspace_id INT NOT NULL, catalog_id INT DEFAULT NULL, installation_id INT NOT NULL, is_active TINYINT(1) DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, delivery_fee_cents INT DEFAULT 0 NOT NULL, pickup_fee_cents INT DEFAULT 0 NOT NULL, minimum_order_value_cents INT DEFAULT 0 NOT NULL, delivery_preparation_time INT DEFAULT 30 NOT NULL, delivery_travel_time INT DEFAULT 60 NOT NULL, auto_reactivate_stock TINYINT(1) DEFAULT 0 NOT NULL, is_scheduling_enabled TINYINT(1) DEFAULT 0 NOT NULL, scheduling_max_days INT DEFAULT 7 NOT NULL, is_delivery_enabled TINYINT(1) DEFAULT 0 NOT NULL, is_pickup_enabled TINYINT(1) DEFAULT 0 NOT NULL, has_colors TINYINT(1) DEFAULT 0 NOT NULL, has_sizes TINYINT(1) DEFAULT 0 NOT NULL, INDEX IDX_E00CEDDE82D40A1F (workspace_id), UNIQUE INDEX UNIQ_E00CEDDECC3C66FC (catalog_id), UNIQUE INDEX UNIQ_E00CEDDE167B88B4 (installation_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE booking__catalog (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE booking__item_colors (id INT AUTO_INCREMENT NOT NULL, item_id INT NOT NULL, name VARCHAR(50) NOT NULL, hex VARCHAR(7) DEFAULT NULL, price_modifier_cents INT DEFAULT 0 NOT NULL, INDEX IDX_F865E561126F525E (item_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE booking__item_sizes (id INT AUTO_INCREMENT NOT NULL, item_id INT NOT NULL, abbreviation VARCHAR(5) NOT NULL, name VARCHAR(20) DEFAULT NULL, price_modifier_cents INT DEFAULT 0 NOT NULL, INDEX IDX_D8E9B708126F525E (item_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE booking__items (id INT AUTO_INCREMENT NOT NULL, catalog_id INT NOT NULL, last_update_source VARCHAR(20) DEFAULT \'admin\' NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, name VARCHAR(255) NOT NULL, description TINYTEXT DEFAULT NULL, image_path VARCHAR(255) DEFAULT NULL, quantity_available INT DEFAULT 0 NOT NULL, min_quantity INT DEFAULT 0 NOT NULL, max_quantity INT DEFAULT 0 NOT NULL, unit_type VARCHAR(255) NOT NULL, is_available TINYINT(1) DEFAULT 0 NOT NULL, unit_amount INT DEFAULT 0 NOT NULL, currency VARCHAR(3) DEFAULT \'BRL\' NOT NULL, INDEX IDX_D0BC3E2FCC3C66FC (catalog_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE booking__order_items (id INT AUTO_INCREMENT NOT NULL, item_id INT DEFAULT NULL, order_id INT NOT NULL, item_color_id INT DEFAULT NULL, item_size_id INT DEFAULT NULL, item_name VARCHAR(255) NOT NULL, unit_type VARCHAR(255) NOT NULL, quantity INT DEFAULT 0 NOT NULL, unit_price_cents INT DEFAULT 0 NOT NULL, INDEX IDX_DEA2CE81126F525E (item_id), INDEX IDX_DEA2CE818D9F6D38 (order_id), INDEX IDX_DEA2CE8116D7D77E (item_color_id), INDEX IDX_DEA2CE8142D08E73 (item_size_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE booking__orders (id INT NOT NULL, catalog_id INT NOT NULL, INDEX IDX_46A25F4DCC3C66FC (catalog_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE booking__shopping_list (id INT AUTO_INCREMENT NOT NULL, booking_id INT NOT NULL, customer_id INT DEFAULT NULL, session_id VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_9FE1F873301C60 (booking_id), INDEX IDX_9FE1F879395C3F3 (customer_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE booking__shopping_list_item (id INT AUTO_INCREMENT NOT NULL, item_id INT NOT NULL, shopping_list_id INT NOT NULL, item_color_id INT DEFAULT NULL, item_size_id INT DEFAULT NULL, quantity INT DEFAULT 0 NOT NULL, is_custom_quantity TINYINT(1) DEFAULT 0 NOT NULL, INDEX IDX_271A9BDD126F525E (item_id), INDEX IDX_271A9BDD23245BF9 (shopping_list_id), INDEX IDX_271A9BDD16D7D77E (item_color_id), INDEX IDX_271A9BDD42D08E73 (item_size_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE bundle_support__chat_presence (id INT AUTO_INCREMENT NOT NULL, ticket_id INT NOT NULL, user_last_seen_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', admin_last_seen_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_26A17B15700047D2 (ticket_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE bundle_support__support_messages (id INT AUTO_INCREMENT NOT NULL, ticket_id INT NOT NULL, author_id INT DEFAULT NULL, content LONGTEXT NOT NULL, telegramMessageId INT DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', isContentEdited TINYINT(1) DEFAULT 0 NOT NULL, INDEX IDX_B2580A3B700047D2 (ticket_id), INDEX IDX_B2580A3BF675F31B (author_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE bundle_support__support_tickets (id INT AUTO_INCREMENT NOT NULL, assigned_admin_id INT DEFAULT NULL, user_id INT NOT NULL, telegram_notification_id VARCHAR(255) DEFAULT NULL, subject VARCHAR(100) NOT NULL, status VARCHAR(255) NOT NULL, priority VARCHAR(255) NOT NULL, type VARCHAR(50) NOT NULL, modifiedAt DATETIME NOT NULL, createdAt DATETIME NOT NULL, claimed_via VARCHAR(50) DEFAULT NULL, INDEX IDX_890CE6719268419 (assigned_admin_id), INDEX IDX_890CE67A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE bundle_support__ticket_events (id INT AUTO_INCREMENT NOT NULL, ticket_id INT NOT NULL, event_type VARCHAR(50) NOT NULL, payload JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', created_at DATETIME NOT NULL, INDEX IDX_52315601700047D2 (ticket_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE commercial__accounts (id INT NOT NULL, logo_path VARCHAR(255) DEFAULT NULL, logo_type VARCHAR(10) DEFAULT \'square\' NOT NULL, cover_path VARCHAR(255) DEFAULT NULL, slogan VARCHAR(255) DEFAULT NULL, description LONGTEXT DEFAULT NULL, category VARCHAR(100) NOT NULL, subcategory VARCHAR(100) DEFAULT NULL, subcategory_label VARCHAR(100) DEFAULT NULL, created_at DATETIME NOT NULL, modified_at DATETIME NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE core__notifications (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, message LONGTEXT NOT NULL, type VARCHAR(20) NOT NULL, owner_type VARCHAR(30) NOT NULL, owner_id INT NOT NULL, link LONGTEXT DEFAULT NULL, is_read TINYINT(1) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', read_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE core__push_subscriptions (id INT AUTO_INCREMENT NOT NULL, user_id INT DEFAULT NULL, endpoint LONGTEXT NOT NULL, public_key VARCHAR(255) DEFAULT NULL, auth_token VARCHAR(255) DEFAULT NULL, INDEX IDX_9505C500A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE feature__plugins__instalations (id INT AUTO_INCREMENT NOT NULL, profile_id INT NOT NULL, plugin_id INT NOT NULL, installedAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', lastPaymentAt DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_F5E130D7CCFA12B8 (profile_id), INDEX IDX_F5E130D7EC942BCF (plugin_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE order_adjustments (id INT AUTO_INCREMENT NOT NULL, order_id INT NOT NULL, amount INT NOT NULL, type VARCHAR(255) NOT NULL, description VARCHAR(180) NOT NULL, INDEX IDX_F4E1FCA48D9F6D38 (order_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE order_change_log (id INT AUTO_INCREMENT NOT NULL, order_id INT NOT NULL, field VARCHAR(255) NOT NULL, old_value JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', new_value JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', changed_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', source VARCHAR(50) NOT NULL, note LONGTEXT DEFAULT NULL, INDEX idx_order_change_order (order_id), INDEX idx_order_change_field (field), INDEX idx_order_change_changed_at (changed_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE orders (id INT AUTO_INCREMENT NOT NULL, user_id INT DEFAULT NULL, seller_id INT DEFAULT NULL, order_status VARCHAR(50) DEFAULT \'draft\' NOT NULL, seller_name VARCHAR(180) NOT NULL, delivery_type VARCHAR(30) DEFAULT NULL, payment_flow VARCHAR(50) DEFAULT NULL, payment_method VARCHAR(50) DEFAULT NULL COMMENT \'Payment Method Enum\', schedule_type VARCHAR(20) DEFAULT NULL, scheduled_at DATETIME DEFAULT NULL, scheduled_end_at DATETIME DEFAULT NULL, notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, customer_name VARCHAR(180) NOT NULL, customer_phone VARCHAR(25) NOT NULL, customer_email VARCHAR(180) NOT NULL, delivery_address_text LONGTEXT DEFAULT NULL, pickup_address_text LONGTEXT DEFAULT NULL, shipping_fee_cents INT DEFAULT 0 NOT NULL, subtotal_cents INT DEFAULT 0 NOT NULL, total_cents INT DEFAULT 0 NOT NULL, items_count INT DEFAULT 0 NOT NULL, order_type VARCHAR(255) NOT NULL, INDEX IDX_E52FFDEEA76ED395 (user_id), INDEX IDX_E52FFDEE8DE820D9 (seller_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE payment_bundle__connected_accounts (id INT AUTO_INCREMENT NOT NULL, profile_id INT DEFAULT NULL, account_id VARCHAR(64) NOT NULL, status VARCHAR(20) DEFAULT \'pending\' NOT NULL, email VARCHAR(255) NOT NULL, country VARCHAR(2) NOT NULL, allow_pix TINYINT(1) DEFAULT 0 NOT NULL, allow_credit_card TINYINT(1) DEFAULT 0 NOT NULL, allow_ticket TINYINT(1) DEFAULT 0 NOT NULL, gateway VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, gateway_type VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_47A7747B9B6B5FBA (account_id), INDEX IDX_47A7747BCCFA12B8 (profile_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE payment_bundle__mercadopago_connect_account (id INT NOT NULL, access_token VARCHAR(512) NOT NULL, refresh_token VARCHAR(512) DEFAULT NULL, public_key VARCHAR(128) DEFAULT NULL, live_mode VARCHAR(128) DEFAULT NULL, expires_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetimetz_immutable)\', PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE payment_bundle__payment_methods (id INT AUTO_INCREMENT NOT NULL, profile_id INT NOT NULL, pix_online_enabled TINYINT(1) DEFAULT 0 NOT NULL, pix_online_gateway VARCHAR(255) DEFAULT NULL, card_online_enabled TINYINT(1) DEFAULT 0 NOT NULL, card_online_gateway VARCHAR(255) DEFAULT NULL, ticket_online_enabled TINYINT(1) DEFAULT 0 NOT NULL, ticket_online_gateway VARCHAR(255) DEFAULT NULL, accept_store_credit TINYINT(1) DEFAULT 0 NOT NULL, accept_cash TINYINT(1) DEFAULT 0 NOT NULL, accept_card_on_delivery TINYINT(1) DEFAULT 0 NOT NULL, accept_pix_on_delivery TINYINT(1) DEFAULT 0 NOT NULL, UNIQUE INDEX UNIQ_93924E7ECCFA12B8 (profile_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE payment_bundle__payments (id INT AUTO_INCREMENT NOT NULL, connected_account_id INT DEFAULT NULL, user_id INT DEFAULT NULL, gateway_session_id VARCHAR(180) DEFAULT NULL, gateway_transaction_id VARCHAR(180) DEFAULT NULL, pix_qr_code LONGTEXT DEFAULT NULL, pix_qr_code_base64 LONGTEXT DEFAULT NULL, gateway_coupon_id VARCHAR(180) DEFAULT NULL, gateway VARCHAR(255) NOT NULL, status VARCHAR(255) NOT NULL, context_type VARCHAR(255) NOT NULL, context_id VARCHAR(50) NOT NULL, amount INT DEFAULT 0 NOT NULL, platform_fee INT DEFAULT 0 NOT NULL, gateway_fee INT DEFAULT 0 NOT NULL, requires_fee_collection TINYINT(1) DEFAULT 0 NOT NULL, fee_collection_status VARCHAR(20) DEFAULT \'not_applicable\' NOT NULL, gateway_fee_description VARCHAR(255) DEFAULT NULL, method_type VARCHAR(20) DEFAULT \'unknown\' NOT NULL, currency VARCHAR(3) DEFAULT \'brl\' NOT NULL, description VARCHAR(255) DEFAULT NULL, checkout_url LONGTEXT DEFAULT NULL, expires_at DATETIME DEFAULT NULL, paid_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_488A9B8323FB3CA8 (connected_account_id), INDEX IDX_488A9B83A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE payment_bundle__refunds (id INT AUTO_INCREMENT NOT NULL, payment_id INT NOT NULL, amount INT DEFAULT 0 NOT NULL, status VARCHAR(255) NOT NULL, gateway_refund_id VARCHAR(255) DEFAULT NULL, attempts INT DEFAULT 0 NOT NULL, next_attempt_at DATETIME DEFAULT NULL, error_logs JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_240A06264C3A3BB (payment_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE payment_bundle__stripe_connect_account (id INT NOT NULL, business_type VARCHAR(20) DEFAULT NULL, details_submitted TINYINT(1) DEFAULT NULL, charges_enabled TINYINT(1) DEFAULT NULL, payouts_enabled TINYINT(1) DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE plugin__kernel_sync (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, description VARCHAR(255) NOT NULL, identifier VARCHAR(255) NOT NULL, unit_amount INT DEFAULT 0 NOT NULL, active TINYINT(1) DEFAULT 1 NOT NULL, features JSON NOT NULL COMMENT \'(DC2Type:json)\', type VARCHAR(20) DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', modified_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_50D2789F772E836A (identifier), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE subscriptions (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, stripe_id VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, price INT NOT NULL, features JSON NOT NULL COMMENT \'(DC2Type:json)\', profile_type VARCHAR(50) NOT NULL, status VARCHAR(50) NOT NULL, created_at DATETIME NOT NULL, trial_ends_at DATETIME DEFAULT NULL, current_period_start DATETIME DEFAULT NULL, current_period_end DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_4778A01A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user__addresses (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, street VARBINARY(512) NOT NULL, number VARBINARY(512) DEFAULT NULL, neighborhood VARBINARY(512) NOT NULL, complement VARBINARY(512) DEFAULT NULL, city VARCHAR(124) NOT NULL, state VARCHAR(2) NOT NULL, postalCode VARCHAR(10) NOT NULL, coordsLat VARBINARY(512) NOT NULL, coordsLng VARBINARY(512) NOT NULL, modifiedAt DATETIME NOT NULL, createdAt DATETIME NOT NULL, UNIQUE INDEX UNIQ_853112E7A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user__authentication_methods (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, method VARCHAR(255) NOT NULL, INDEX IDX_78FE0A89A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user__consoles (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, password VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_171A12F9A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user__email_changes (id INT AUTO_INCREMENT NOT NULL, user_id INT DEFAULT NULL, oldEmail VARCHAR(255) NOT NULL, newEmail VARCHAR(255) NOT NULL, createdAt DATETIME NOT NULL, confirmedOldEmailAt DATETIME DEFAULT NULL, INDEX IDX_59354F85A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user__external_ids (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, provider VARCHAR(100) NOT NULL, identifier VARCHAR(255) NOT NULL, synced_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_6425C6A9A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user__google_accounts (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, googleId VARCHAR(255) NOT NULL, email VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, pictureUrl VARCHAR(255) DEFAULT NULL, googleRefreshToken VARCHAR(255) DEFAULT NULL, linked_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_CE2359B5A76ED395 (user_id), UNIQUE INDEX unique_google_id (googleId), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user__notifications (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, title VARCHAR(255) NOT NULL, content LONGTEXT NOT NULL, type VARCHAR(50) NOT NULL, route_path VARCHAR(255) DEFAULT NULL, route_params JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', is_read TINYINT(1) DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_A4D52FA4A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user__preference (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, theme_dark TINYINT(1) NOT NULL, UNIQUE INDEX UNIQ_973989BEA76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user__tokens (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, token VARCHAR(255) NOT NULL, createdAt DATETIME NOT NULL, expiresAt DATETIME NOT NULL, purpose VARCHAR(255) NOT NULL, INDEX IDX_B64E807A76ED395 (user_id), UNIQUE INDEX unique_token (token), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user_console_logs (id INT AUTO_INCREMENT NOT NULL, user_console_id INT NOT NULL, action VARCHAR(255) NOT NULL, details LONGTEXT DEFAULT NULL, logged_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_1795E68DD59E1B73 (user_console_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE users (id INT AUTO_INCREMENT NOT NULL, first_name VARCHAR(50) NOT NULL, last_name VARCHAR(100) NOT NULL, avatar_url VARCHAR(512) DEFAULT NULL, local_avatar_path VARCHAR(255) DEFAULT NULL, email VARCHAR(255) NOT NULL, phone VARCHAR(11) DEFAULT NULL, phone_status VARCHAR(20) DEFAULT \'pending\' NOT NULL, password VARCHAR(255) DEFAULT NULL, roles JSON NOT NULL COMMENT \'(DC2Type:json)\', email_status VARCHAR(255) DEFAULT \'unconfirmed\' NOT NULL, handle VARCHAR(20) NOT NULL, newsletter_subscription TINYINT(1) DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, modified_at DATETIME NOT NULL, UNIQUE INDEX UNIQUE_EMAIL (email), UNIQUE INDEX UNIQUE_HANDLE (handle), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE workspace_profile__addresses (id INT AUTO_INCREMENT NOT NULL, profile_id INT NOT NULL, name VARCHAR(80) NOT NULL, street VARCHAR(100) NOT NULL, number VARCHAR(10) DEFAULT NULL, neighborhood VARCHAR(100) NOT NULL, complement VARCHAR(100) DEFAULT NULL, city VARCHAR(100) NOT NULL, state VARCHAR(2) NOT NULL, postalCode VARCHAR(10) NOT NULL, coordsLat NUMERIC(10, 8) NOT NULL, coordsLng NUMERIC(10, 8) NOT NULL, modifiedAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', createdAt DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', isMainAddress TINYINT(1) DEFAULT 0 NOT NULL, INDEX IDX_398D8B8CCFA12B8 (profile_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE workspace_profile__contacts (id INT AUTO_INCREMENT NOT NULL, profile_id INT NOT NULL, phone VARCHAR(20) NOT NULL, email VARCHAR(255) DEFAULT NULL, billing_email VARCHAR(255) DEFAULT NULL, isPhoneWhatsapp TINYINT(1) DEFAULT 0 NOT NULL, createdAt DATETIME NOT NULL, modifiedAt DATETIME NOT NULL, UNIQUE INDEX UNIQ_67785627CCFA12B8 (profile_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE workspace_profile__daily_hours (id INT AUTO_INCREMENT NOT NULL, weekday_hour_id INT DEFAULT NULL, weekday VARCHAR(3) NOT NULL, isBusinessOpen TINYINT(1) NOT NULL, openingTime TIME NOT NULL, closingTime TIME NOT NULL, additionalOpeningTime TIME NOT NULL, additionalClosingTime TIME NOT NULL, isAdditionalTimeSaved TINYINT(1) NOT NULL, INDEX IDX_92D8FE392E3D2CC9 (weekday_hour_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE workspace_profile__slug_change_history (id INT AUTO_INCREMENT NOT NULL, workspace_profile_id INT NOT NULL, slug VARCHAR(20) NOT NULL, changed_at DATETIME NOT NULL, INDEX IDX_8B7809DE254D9BB7 (workspace_profile_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE workspace_profile__weekday_hours (id INT AUTO_INCREMENT NOT NULL, profile_id INT NOT NULL, hourType VARCHAR(50) NOT NULL, createdAt DATETIME NOT NULL, modifiedAt DATETIME NOT NULL, UNIQUE INDEX UNIQ_15C545DCCCFA12B8 (profile_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE workspace_profiles (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, slug VARCHAR(30) NOT NULL, name VARCHAR(120) NOT NULL, isActive TINYINT(1) DEFAULT 0 NOT NULL, absence_message VARCHAR(255) DEFAULT NULL, onboarding_status VARCHAR(20) DEFAULT \'pending\' NOT NULL, profile_type VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_1C3A6153989D9B62 (slug), INDEX IDX_1C3A6153A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', available_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', delivered_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_75EA56E0FB7336F0 (queue_name), INDEX IDX_75EA56E0E3BD61CE (available_at), INDEX IDX_75EA56E016BA31DB (delivered_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE booking ADD CONSTRAINT FK_E00CEDDE82D40A1F FOREIGN KEY (workspace_id) REFERENCES workspace_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking ADD CONSTRAINT FK_E00CEDDECC3C66FC FOREIGN KEY (catalog_id) REFERENCES booking__catalog (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE booking ADD CONSTRAINT FK_E00CEDDE167B88B4 FOREIGN KEY (installation_id) REFERENCES feature__plugins__instalations (id)');
        $this->addSql('ALTER TABLE booking__item_colors ADD CONSTRAINT FK_F865E561126F525E FOREIGN KEY (item_id) REFERENCES booking__items (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking__item_sizes ADD CONSTRAINT FK_D8E9B708126F525E FOREIGN KEY (item_id) REFERENCES booking__items (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking__items ADD CONSTRAINT FK_D0BC3E2FCC3C66FC FOREIGN KEY (catalog_id) REFERENCES booking__catalog (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking__order_items ADD CONSTRAINT FK_DEA2CE81126F525E FOREIGN KEY (item_id) REFERENCES booking__items (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE booking__order_items ADD CONSTRAINT FK_DEA2CE818D9F6D38 FOREIGN KEY (order_id) REFERENCES booking__orders (id)');
        $this->addSql('ALTER TABLE booking__order_items ADD CONSTRAINT FK_DEA2CE8116D7D77E FOREIGN KEY (item_color_id) REFERENCES booking__item_colors (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE booking__order_items ADD CONSTRAINT FK_DEA2CE8142D08E73 FOREIGN KEY (item_size_id) REFERENCES booking__item_sizes (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE booking__orders ADD CONSTRAINT FK_46A25F4DCC3C66FC FOREIGN KEY (catalog_id) REFERENCES booking__catalog (id)');
        $this->addSql('ALTER TABLE booking__orders ADD CONSTRAINT FK_46A25F4DBF396750 FOREIGN KEY (id) REFERENCES orders (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking__shopping_list ADD CONSTRAINT FK_9FE1F873301C60 FOREIGN KEY (booking_id) REFERENCES booking (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking__shopping_list ADD CONSTRAINT FK_9FE1F879395C3F3 FOREIGN KEY (customer_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking__shopping_list_item ADD CONSTRAINT FK_271A9BDD126F525E FOREIGN KEY (item_id) REFERENCES booking__items (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking__shopping_list_item ADD CONSTRAINT FK_271A9BDD23245BF9 FOREIGN KEY (shopping_list_id) REFERENCES booking__shopping_list (id)');
        $this->addSql('ALTER TABLE booking__shopping_list_item ADD CONSTRAINT FK_271A9BDD16D7D77E FOREIGN KEY (item_color_id) REFERENCES booking__item_colors (id)');
        $this->addSql('ALTER TABLE booking__shopping_list_item ADD CONSTRAINT FK_271A9BDD42D08E73 FOREIGN KEY (item_size_id) REFERENCES booking__item_sizes (id)');
        $this->addSql('ALTER TABLE bundle_support__chat_presence ADD CONSTRAINT FK_26A17B15700047D2 FOREIGN KEY (ticket_id) REFERENCES bundle_support__support_tickets (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE bundle_support__support_messages ADD CONSTRAINT FK_B2580A3B700047D2 FOREIGN KEY (ticket_id) REFERENCES bundle_support__support_tickets (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE bundle_support__support_messages ADD CONSTRAINT FK_B2580A3BF675F31B FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE bundle_support__support_tickets ADD CONSTRAINT FK_890CE6719268419 FOREIGN KEY (assigned_admin_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE bundle_support__support_tickets ADD CONSTRAINT FK_890CE67A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE bundle_support__ticket_events ADD CONSTRAINT FK_52315601700047D2 FOREIGN KEY (ticket_id) REFERENCES bundle_support__support_tickets (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE commercial__accounts ADD CONSTRAINT FK_E56FAED8BF396750 FOREIGN KEY (id) REFERENCES workspace_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE core__push_subscriptions ADD CONSTRAINT FK_9505C500A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE feature__plugins__instalations ADD CONSTRAINT FK_F5E130D7CCFA12B8 FOREIGN KEY (profile_id) REFERENCES workspace_profiles (id)');
        $this->addSql('ALTER TABLE feature__plugins__instalations ADD CONSTRAINT FK_F5E130D7EC942BCF FOREIGN KEY (plugin_id) REFERENCES plugin__kernel_sync (id)');
        $this->addSql('ALTER TABLE order_adjustments ADD CONSTRAINT FK_F4E1FCA48D9F6D38 FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE order_change_log ADD CONSTRAINT FK_EDC0F78D8D9F6D38 FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE orders ADD CONSTRAINT FK_E52FFDEEA76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE orders ADD CONSTRAINT FK_E52FFDEE8DE820D9 FOREIGN KEY (seller_id) REFERENCES workspace_profiles (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE payment_bundle__connected_accounts ADD CONSTRAINT FK_47A7747BCCFA12B8 FOREIGN KEY (profile_id) REFERENCES workspace_profiles (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE payment_bundle__mercadopago_connect_account ADD CONSTRAINT FK_8B6978C2BF396750 FOREIGN KEY (id) REFERENCES payment_bundle__connected_accounts (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE payment_bundle__payment_methods ADD CONSTRAINT FK_93924E7ECCFA12B8 FOREIGN KEY (profile_id) REFERENCES workspace_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE payment_bundle__payments ADD CONSTRAINT FK_488A9B8323FB3CA8 FOREIGN KEY (connected_account_id) REFERENCES payment_bundle__connected_accounts (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE payment_bundle__payments ADD CONSTRAINT FK_488A9B83A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE payment_bundle__refunds ADD CONSTRAINT FK_240A06264C3A3BB FOREIGN KEY (payment_id) REFERENCES payment_bundle__payments (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE payment_bundle__stripe_connect_account ADD CONSTRAINT FK_5CF99585BF396750 FOREIGN KEY (id) REFERENCES payment_bundle__connected_accounts (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE subscriptions ADD CONSTRAINT FK_4778A01A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user__addresses ADD CONSTRAINT FK_853112E7A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE user__authentication_methods ADD CONSTRAINT FK_78FE0A89A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user__consoles ADD CONSTRAINT FK_171A12F9A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE user__email_changes ADD CONSTRAINT FK_59354F85A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user__external_ids ADD CONSTRAINT FK_6425C6A9A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE user__google_accounts ADD CONSTRAINT FK_CE2359B5A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user__notifications ADD CONSTRAINT FK_A4D52FA4A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user__preference ADD CONSTRAINT FK_973989BEA76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE user__tokens ADD CONSTRAINT FK_B64E807A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_console_logs ADD CONSTRAINT FK_1795E68DD59E1B73 FOREIGN KEY (user_console_id) REFERENCES user__consoles (id)');
        $this->addSql('ALTER TABLE workspace_profile__addresses ADD CONSTRAINT FK_398D8B8CCFA12B8 FOREIGN KEY (profile_id) REFERENCES workspace_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE workspace_profile__contacts ADD CONSTRAINT FK_67785627CCFA12B8 FOREIGN KEY (profile_id) REFERENCES workspace_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE workspace_profile__daily_hours ADD CONSTRAINT FK_92D8FE392E3D2CC9 FOREIGN KEY (weekday_hour_id) REFERENCES workspace_profile__weekday_hours (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE workspace_profile__slug_change_history ADD CONSTRAINT FK_8B7809DE254D9BB7 FOREIGN KEY (workspace_profile_id) REFERENCES workspace_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE workspace_profile__weekday_hours ADD CONSTRAINT FK_15C545DCCCFA12B8 FOREIGN KEY (profile_id) REFERENCES workspace_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE workspace_profiles ADD CONSTRAINT FK_1C3A6153A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE booking DROP FOREIGN KEY FK_E00CEDDE82D40A1F');
        $this->addSql('ALTER TABLE booking DROP FOREIGN KEY FK_E00CEDDECC3C66FC');
        $this->addSql('ALTER TABLE booking DROP FOREIGN KEY FK_E00CEDDE167B88B4');
        $this->addSql('ALTER TABLE booking__item_colors DROP FOREIGN KEY FK_F865E561126F525E');
        $this->addSql('ALTER TABLE booking__item_sizes DROP FOREIGN KEY FK_D8E9B708126F525E');
        $this->addSql('ALTER TABLE booking__items DROP FOREIGN KEY FK_D0BC3E2FCC3C66FC');
        $this->addSql('ALTER TABLE booking__order_items DROP FOREIGN KEY FK_DEA2CE81126F525E');
        $this->addSql('ALTER TABLE booking__order_items DROP FOREIGN KEY FK_DEA2CE818D9F6D38');
        $this->addSql('ALTER TABLE booking__order_items DROP FOREIGN KEY FK_DEA2CE8116D7D77E');
        $this->addSql('ALTER TABLE booking__order_items DROP FOREIGN KEY FK_DEA2CE8142D08E73');
        $this->addSql('ALTER TABLE booking__orders DROP FOREIGN KEY FK_46A25F4DCC3C66FC');
        $this->addSql('ALTER TABLE booking__orders DROP FOREIGN KEY FK_46A25F4DBF396750');
        $this->addSql('ALTER TABLE booking__shopping_list DROP FOREIGN KEY FK_9FE1F873301C60');
        $this->addSql('ALTER TABLE booking__shopping_list DROP FOREIGN KEY FK_9FE1F879395C3F3');
        $this->addSql('ALTER TABLE booking__shopping_list_item DROP FOREIGN KEY FK_271A9BDD126F525E');
        $this->addSql('ALTER TABLE booking__shopping_list_item DROP FOREIGN KEY FK_271A9BDD23245BF9');
        $this->addSql('ALTER TABLE booking__shopping_list_item DROP FOREIGN KEY FK_271A9BDD16D7D77E');
        $this->addSql('ALTER TABLE booking__shopping_list_item DROP FOREIGN KEY FK_271A9BDD42D08E73');
        $this->addSql('ALTER TABLE bundle_support__chat_presence DROP FOREIGN KEY FK_26A17B15700047D2');
        $this->addSql('ALTER TABLE bundle_support__support_messages DROP FOREIGN KEY FK_B2580A3B700047D2');
        $this->addSql('ALTER TABLE bundle_support__support_messages DROP FOREIGN KEY FK_B2580A3BF675F31B');
        $this->addSql('ALTER TABLE bundle_support__support_tickets DROP FOREIGN KEY FK_890CE6719268419');
        $this->addSql('ALTER TABLE bundle_support__support_tickets DROP FOREIGN KEY FK_890CE67A76ED395');
        $this->addSql('ALTER TABLE bundle_support__ticket_events DROP FOREIGN KEY FK_52315601700047D2');
        $this->addSql('ALTER TABLE commercial__accounts DROP FOREIGN KEY FK_E56FAED8BF396750');
        $this->addSql('ALTER TABLE core__push_subscriptions DROP FOREIGN KEY FK_9505C500A76ED395');
        $this->addSql('ALTER TABLE feature__plugins__instalations DROP FOREIGN KEY FK_F5E130D7CCFA12B8');
        $this->addSql('ALTER TABLE feature__plugins__instalations DROP FOREIGN KEY FK_F5E130D7EC942BCF');
        $this->addSql('ALTER TABLE order_adjustments DROP FOREIGN KEY FK_F4E1FCA48D9F6D38');
        $this->addSql('ALTER TABLE order_change_log DROP FOREIGN KEY FK_EDC0F78D8D9F6D38');
        $this->addSql('ALTER TABLE orders DROP FOREIGN KEY FK_E52FFDEEA76ED395');
        $this->addSql('ALTER TABLE orders DROP FOREIGN KEY FK_E52FFDEE8DE820D9');
        $this->addSql('ALTER TABLE payment_bundle__connected_accounts DROP FOREIGN KEY FK_47A7747BCCFA12B8');
        $this->addSql('ALTER TABLE payment_bundle__mercadopago_connect_account DROP FOREIGN KEY FK_8B6978C2BF396750');
        $this->addSql('ALTER TABLE payment_bundle__payment_methods DROP FOREIGN KEY FK_93924E7ECCFA12B8');
        $this->addSql('ALTER TABLE payment_bundle__payments DROP FOREIGN KEY FK_488A9B8323FB3CA8');
        $this->addSql('ALTER TABLE payment_bundle__payments DROP FOREIGN KEY FK_488A9B83A76ED395');
        $this->addSql('ALTER TABLE payment_bundle__refunds DROP FOREIGN KEY FK_240A06264C3A3BB');
        $this->addSql('ALTER TABLE payment_bundle__stripe_connect_account DROP FOREIGN KEY FK_5CF99585BF396750');
        $this->addSql('ALTER TABLE subscriptions DROP FOREIGN KEY FK_4778A01A76ED395');
        $this->addSql('ALTER TABLE user__addresses DROP FOREIGN KEY FK_853112E7A76ED395');
        $this->addSql('ALTER TABLE user__authentication_methods DROP FOREIGN KEY FK_78FE0A89A76ED395');
        $this->addSql('ALTER TABLE user__consoles DROP FOREIGN KEY FK_171A12F9A76ED395');
        $this->addSql('ALTER TABLE user__email_changes DROP FOREIGN KEY FK_59354F85A76ED395');
        $this->addSql('ALTER TABLE user__external_ids DROP FOREIGN KEY FK_6425C6A9A76ED395');
        $this->addSql('ALTER TABLE user__google_accounts DROP FOREIGN KEY FK_CE2359B5A76ED395');
        $this->addSql('ALTER TABLE user__notifications DROP FOREIGN KEY FK_A4D52FA4A76ED395');
        $this->addSql('ALTER TABLE user__preference DROP FOREIGN KEY FK_973989BEA76ED395');
        $this->addSql('ALTER TABLE user__tokens DROP FOREIGN KEY FK_B64E807A76ED395');
        $this->addSql('ALTER TABLE user_console_logs DROP FOREIGN KEY FK_1795E68DD59E1B73');
        $this->addSql('ALTER TABLE workspace_profile__addresses DROP FOREIGN KEY FK_398D8B8CCFA12B8');
        $this->addSql('ALTER TABLE workspace_profile__contacts DROP FOREIGN KEY FK_67785627CCFA12B8');
        $this->addSql('ALTER TABLE workspace_profile__daily_hours DROP FOREIGN KEY FK_92D8FE392E3D2CC9');
        $this->addSql('ALTER TABLE workspace_profile__slug_change_history DROP FOREIGN KEY FK_8B7809DE254D9BB7');
        $this->addSql('ALTER TABLE workspace_profile__weekday_hours DROP FOREIGN KEY FK_15C545DCCCFA12B8');
        $this->addSql('ALTER TABLE workspace_profiles DROP FOREIGN KEY FK_1C3A6153A76ED395');
        $this->addSql('DROP TABLE booking');
        $this->addSql('DROP TABLE booking__catalog');
        $this->addSql('DROP TABLE booking__item_colors');
        $this->addSql('DROP TABLE booking__item_sizes');
        $this->addSql('DROP TABLE booking__items');
        $this->addSql('DROP TABLE booking__order_items');
        $this->addSql('DROP TABLE booking__orders');
        $this->addSql('DROP TABLE booking__shopping_list');
        $this->addSql('DROP TABLE booking__shopping_list_item');
        $this->addSql('DROP TABLE bundle_support__chat_presence');
        $this->addSql('DROP TABLE bundle_support__support_messages');
        $this->addSql('DROP TABLE bundle_support__support_tickets');
        $this->addSql('DROP TABLE bundle_support__ticket_events');
        $this->addSql('DROP TABLE commercial__accounts');
        $this->addSql('DROP TABLE core__notifications');
        $this->addSql('DROP TABLE core__push_subscriptions');
        $this->addSql('DROP TABLE feature__plugins__instalations');
        $this->addSql('DROP TABLE order_adjustments');
        $this->addSql('DROP TABLE order_change_log');
        $this->addSql('DROP TABLE orders');
        $this->addSql('DROP TABLE payment_bundle__connected_accounts');
        $this->addSql('DROP TABLE payment_bundle__mercadopago_connect_account');
        $this->addSql('DROP TABLE payment_bundle__payment_methods');
        $this->addSql('DROP TABLE payment_bundle__payments');
        $this->addSql('DROP TABLE payment_bundle__refunds');
        $this->addSql('DROP TABLE payment_bundle__stripe_connect_account');
        $this->addSql('DROP TABLE plugin__kernel_sync');
        $this->addSql('DROP TABLE subscriptions');
        $this->addSql('DROP TABLE user__addresses');
        $this->addSql('DROP TABLE user__authentication_methods');
        $this->addSql('DROP TABLE user__consoles');
        $this->addSql('DROP TABLE user__email_changes');
        $this->addSql('DROP TABLE user__external_ids');
        $this->addSql('DROP TABLE user__google_accounts');
        $this->addSql('DROP TABLE user__notifications');
        $this->addSql('DROP TABLE user__preference');
        $this->addSql('DROP TABLE user__tokens');
        $this->addSql('DROP TABLE user_console_logs');
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE workspace_profile__addresses');
        $this->addSql('DROP TABLE workspace_profile__contacts');
        $this->addSql('DROP TABLE workspace_profile__daily_hours');
        $this->addSql('DROP TABLE workspace_profile__slug_change_history');
        $this->addSql('DROP TABLE workspace_profile__weekday_hours');
        $this->addSql('DROP TABLE workspace_profiles');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
