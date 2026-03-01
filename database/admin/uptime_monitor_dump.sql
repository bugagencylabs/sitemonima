-- =====================================================
-- Uptime Monitor Database Dump
-- Complete schema with seed data for development
-- Created: 2026-02-23
-- =====================================================

-- Drop existing tables if they exist (clean slate)
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `response_time_alerts`;
DROP TABLE IF EXISTS `maintenance_windows`;
DROP TABLE IF EXISTS `status_page_monitor`;
DROP TABLE IF EXISTS `monitor_notification_channel`;
DROP TABLE IF EXISTS `status_pages`;
DROP TABLE IF EXISTS `incident_updates`;
DROP TABLE IF EXISTS `incidents`;
DROP TABLE IF EXISTS `check_results`;
DROP TABLE IF EXISTS `notification_channels`;
DROP TABLE IF EXISTS `monitors`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `subscriptions`;
DROP TABLE IF EXISTS `plans`;
DROP TABLE IF EXISTS `organization_members`;
DROP TABLE IF EXISTS `organizations`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `personal_access_tokens`;
DROP TABLE IF EXISTS `migrations`;
DROP TABLE IF EXISTS `cache`;
DROP TABLE IF EXISTS `cache_locks`;
DROP TABLE IF EXISTS `jobs`;
DROP TABLE IF EXISTS `job_batches`;
DROP TABLE IF EXISTS `failed_jobs`;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- USERS TABLE
-- =====================================================
CREATE TABLE `users` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `timezone` VARCHAR(50) DEFAULT 'UTC',
    `email_verified_at` TIMESTAMP NULL,
    `remember_token` VARCHAR(100) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `is_admin` TINYINT(1) DEFAULT 0,
    `is_system_admin` TINYINT(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ORGANIZATIONS TABLE
-- =====================================================
CREATE TABLE `organizations` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `plan` VARCHAR(50) DEFAULT 'free',
    `max_monitors` INT DEFAULT 3,
    `max_members` INT DEFAULT 1,
    `custom_branding` TINYINT(1) DEFAULT 0,
    `status` VARCHAR(50) DEFAULT 'active',
    `billing_email` VARCHAR(255) NULL,
    `logo_url` VARCHAR(500) NULL,
    `owner_id` CHAR(36) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_slug` (`slug`),
    INDEX `idx_status` (`status`),
    FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ORGANIZATION MEMBERS TABLE
-- =====================================================
CREATE TABLE `organization_members` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `organization_id` CHAR(36) NOT NULL,
    `user_id` CHAR(36) NOT NULL,
    `role` VARCHAR(50) NOT NULL DEFAULT 'member',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_org_user` (`organization_id`, `user_id`),
    FOREIGN KEY (`organization_id`) REFERENCES `organizations`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- PLANS TABLE
-- =====================================================
CREATE TABLE `plans` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `description` TEXT NULL,
    `price_cents` INT NOT NULL DEFAULT 0,
    `interval` VARCHAR(50) NOT NULL DEFAULT 'monthly',
    `max_monitors` INT NOT NULL DEFAULT 3,
    `max_users` INT NOT NULL DEFAULT 1,
    `max_status_pages` INT NOT NULL DEFAULT 0,
    `check_interval_minutes` INT DEFAULT 5,
    `custom_branding` TINYINT(1) DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_slug` (`slug`),
    INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- SUBSCRIPTIONS TABLE
-- =====================================================
CREATE TABLE `subscriptions` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `organization_id` CHAR(36) NOT NULL,
    `plan_id` CHAR(36) NOT NULL,
    `status` VARCHAR(50) NOT NULL DEFAULT 'active',
    `current_period_start` TIMESTAMP NOT NULL,
    `current_period_end` TIMESTAMP NOT NULL,
    `canceled_at` TIMESTAMP NULL,
    `payment_provider` VARCHAR(100) NULL,
    `payment_provider_subscription_id` VARCHAR(255) NULL,
    `trial_ends_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_status_period` (`status`, `current_period_end`),
    INDEX `idx_organization` (`organization_id`),
    FOREIGN KEY (`organization_id`) REFERENCES `organizations`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`plan_id`) REFERENCES `plans`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- PAYMENTS TABLE
-- =====================================================
CREATE TABLE `payments` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `organization_id` CHAR(36) NOT NULL,
    `subscription_id` CHAR(36) NOT NULL,
    `amount_cents` INT NOT NULL,
    `currency` VARCHAR(10) DEFAULT 'USD',
    `status` VARCHAR(50) NOT NULL,
    `payment_provider` VARCHAR(100) NULL,
    `payment_provider_payment_id` VARCHAR(255) NULL,
    `invoice_url` VARCHAR(500) NULL,
    `receipt_url` VARCHAR(500) NULL,
    `failure_reason` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_org_created` (`organization_id`, `created_at`),
    INDEX `idx_status` (`status`),
    FOREIGN KEY (`organization_id`) REFERENCES `organizations`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- MONITORS TABLE
-- =====================================================
CREATE TABLE `monitors` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `organization_id` CHAR(36) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `type` VARCHAR(50) NOT NULL DEFAULT 'http',
    `url` VARCHAR(500) NOT NULL,
    `method` VARCHAR(10) DEFAULT 'GET',
    `interval_seconds` INT DEFAULT 300,
    `timeout_seconds` INT DEFAULT 30,
    `expected_status_code` INT NULL,
    `expected_keyword` VARCHAR(255) NULL,
    `headers` JSON NULL,
    `body` TEXT NULL,
    `follow_redirects` TINYINT(1) DEFAULT 1,
    `verify_ssl` TINYINT(1) DEFAULT 1,
    `status` VARCHAR(50) DEFAULT 'pending',
    `last_checked_at` TIMESTAMP NULL,
    `last_status_change_at` TIMESTAMP NULL,
    `consecutive_failures` INT DEFAULT 0,
    `consecutive_successes` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_org_status` (`organization_id`, `status`),
    INDEX `idx_last_checked` (`last_checked_at`),
    FOREIGN KEY (`organization_id`) REFERENCES `organizations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- NOTIFICATION CHANNELS TABLE
-- =====================================================
CREATE TABLE `notification_channels` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `organization_id` CHAR(36) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `type` VARCHAR(50) NOT NULL,
    `config` JSON NOT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_org_type` (`organization_id`, `type`),
    FOREIGN KEY (`organization_id`) REFERENCES `organizations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- MONITOR NOTIFICATION CHANNEL TABLE (PIVOT)
-- =====================================================
CREATE TABLE `monitor_notification_channel` (
    `monitor_id` CHAR(36) NOT NULL,
    `notification_channel_id` CHAR(36) NOT NULL,
    `on_down` TINYINT(1) DEFAULT 1,
    `on_up` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`monitor_id`, `notification_channel_id`),
    FOREIGN KEY (`monitor_id`) REFERENCES `monitors`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`notification_channel_id`) REFERENCES `notification_channels`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- CHECK RESULTS TABLE
-- =====================================================
CREATE TABLE `check_results` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `monitor_id` CHAR(36) NOT NULL,
    `status` VARCHAR(50) NOT NULL,
    `response_time_ms` INT NULL,
    `status_code` INT NULL,
    `response_body` TEXT NULL,
    `error_message` TEXT NULL,
    `checked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_monitor_checked` (`monitor_id`, `checked_at`),
    INDEX `idx_status` (`status`),
    FOREIGN KEY (`monitor_id`) REFERENCES `monitors`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- INCIDENTS TABLE
-- =====================================================
CREATE TABLE `incidents` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `organization_id` CHAR(36) NOT NULL,
    `monitor_id` CHAR(36) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NULL,
    `status` VARCHAR(50) DEFAULT 'open',
    `started_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `resolved_at` TIMESTAMP NULL,
    `duration_seconds` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_org_status` (`organization_id`, `status`),
    INDEX `idx_monitor` (`monitor_id`),
    INDEX `idx_started` (`started_at`),
    FOREIGN KEY (`organization_id`) REFERENCES `organizations`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`monitor_id`) REFERENCES `monitors`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- INCIDENT UPDATES TABLE
-- =====================================================
CREATE TABLE `incident_updates` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `incident_id` CHAR(36) NOT NULL,
    `message` TEXT NOT NULL,
    `status` VARCHAR(50) NULL,
    `created_by` CHAR(36) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_incident` (`incident_id`),
    FOREIGN KEY (`incident_id`) REFERENCES `incidents`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- STATUS PAGES TABLE
-- =====================================================
CREATE TABLE `status_pages` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `organization_id` CHAR(36) NOT NULL UNIQUE,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NULL,
    `logo_url` VARCHAR(500) NULL,
    `custom_css` TEXT NULL,
    `is_public` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_slug` (`slug`),
    FOREIGN KEY (`organization_id`) REFERENCES `organizations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- STATUS PAGE MONITOR TABLE (PIVOT)
-- =====================================================
CREATE TABLE `status_page_monitor` (
    `status_page_id` CHAR(36) NOT NULL,
    `monitor_id` CHAR(36) NOT NULL,
    `display_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`status_page_id`, `monitor_id`),
    FOREIGN KEY (`status_page_id`) REFERENCES `status_pages`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`monitor_id`) REFERENCES `monitors`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- MAINTENANCE WINDOWS TABLE
-- =====================================================
CREATE TABLE `maintenance_windows` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `organization_id` CHAR(36) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NULL,
    `starts_at` TIMESTAMP NOT NULL,
    `ends_at` TIMESTAMP NOT NULL,
    `affected_monitors` JSON NULL,
    `status` VARCHAR(50) DEFAULT 'scheduled',
    `created_by` CHAR(36) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_org_dates` (`organization_id`, `starts_at`, `ends_at`),
    INDEX `idx_status` (`status`),
    FOREIGN KEY (`organization_id`) REFERENCES `organizations`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- RESPONSE TIME ALERTS TABLE
-- =====================================================
CREATE TABLE `response_time_alerts` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `monitor_id` CHAR(36) NOT NULL,
    `threshold_ms` INT NOT NULL,
    `consecutive_breaches` INT DEFAULT 3,
    `is_active` TINYINT(1) DEFAULT 1,
    `last_triggered_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_monitor` (`monitor_id`),
    FOREIGN KEY (`monitor_id`) REFERENCES `monitors`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- LARAVEL SUPPORTING TABLES
-- =====================================================

CREATE TABLE `migrations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `migration` VARCHAR(255) NOT NULL,
    `batch` INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `personal_access_tokens` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `tokenable_type` VARCHAR(255) NOT NULL,
    `tokenable_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `token` VARCHAR(64) NOT NULL UNIQUE,
    `abilities` TEXT NULL,
    `last_used_at` TIMESTAMP NULL,
    `expires_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_tokenable` (`tokenable_type`, `tokenable_id`),
    INDEX `idx_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache` (
    `key` VARCHAR(255) NOT NULL PRIMARY KEY,
    `value` MEDIUMTEXT NOT NULL,
    `expiration` INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache_locks` (
    `key` VARCHAR(255) NOT NULL PRIMARY KEY,
    `owner` VARCHAR(255) NOT NULL,
    `expiration` INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `queue` VARCHAR(255) NOT NULL,
    `payload` LONGTEXT NOT NULL,
    `attempts` TINYINT UNSIGNED NOT NULL,
    `reserved_at` INT UNSIGNED NULL,
    `available_at` INT UNSIGNED NOT NULL,
    `created_at` INT UNSIGNED NOT NULL,
    INDEX `idx_queue_reserved` (`queue`, `reserved_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_batches` (
    `id` VARCHAR(255) NOT NULL PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `total_jobs` INT NOT NULL,
    `pending_jobs` INT NOT NULL,
    `failed_jobs` INT NOT NULL,
    `failed_job_ids` LONGTEXT NOT NULL,
    `options` MEDIUMTEXT NULL,
    `cancelled_at` INT NULL,
    `created_at` INT NOT NULL,
    `finished_at` INT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `uuid` VARCHAR(255) NOT NULL UNIQUE,
    `connection` TEXT NOT NULL,
    `queue` TEXT NOT NULL,
    `payload` LONGTEXT NOT NULL,
    `exception` LONGTEXT NOT NULL,
    `failed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- SEED DATA
-- =====================================================

-- Admin Users
INSERT INTO `users` (`id`, `email`, `password_hash`, `name`, `timezone`, `email_verified_at`, `is_admin`, `is_system_admin`) VALUES
('550e8400-e29b-41d4-a716-446655440000', 'admin@sitemonitor.io', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'UTC', NOW(), 1, 1),
('550e8400-e29b-41d4-a716-446655440001', 'billing@sitemonitor.io', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Billing Administrator', 'UTC', NOW(), 1, 0),
('550e8400-e29b-41d4-a716-446655440002', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Doe', 'America/New_York', NOW(), 0, 0),
('550e8400-e29b-41d4-a716-446655440003', 'jane@acme.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane Smith', 'Europe/London', NOW(), 0, 0),
('550e8400-e29b-41d4-a716-446655440004', 'mike@techcorp.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mike Johnson', 'America/Los_Angeles', NOW(), 0, 0);

-- Note: Password for all seeded users is 'password'

-- Plans
INSERT INTO `plans` (`id`, `name`, `slug`, `description`, `price_cents`, `interval`, `max_monitors`, `max_users`, `max_status_pages`, `check_interval_minutes`, `custom_branding`, `is_active`) VALUES
('660e8400-e29b-41d4-a716-446655440000', 'Free', 'free', 'Perfect for personal projects and small websites', 0, 'monthly', 3, 1, 0, 5, 0, 1),
('660e8400-e29b-41d4-a716-446655440001', 'Starter', 'starter', 'For small teams and growing businesses', 1000, 'monthly', 10, 5, 1, 1, 0, 1),
('660e8400-e29b-41d4-a716-446655440002', 'Pro', 'pro', 'For growing businesses with advanced needs', 2900, 'monthly', 50, 20, 5, 1, 1, 1),
('660e8400-e29b-41d4-a716-446655440003', 'Enterprise', 'enterprise', 'For large organizations with custom requirements', 9900, 'monthly', 200, 100, 20, 1, 1, 1);

-- Organizations
INSERT INTO `organizations` (`id`, `name`, `slug`, `plan`, `max_monitors`, `max_members`, `custom_branding`, `status`, `billing_email`, `logo_url`, `owner_id`, `created_at`) VALUES
('770e8400-e29b-41d4-a716-446655440000', 'Acme Corporation', 'acme-corp', 'pro', 50, 20, 1, 'active', 'billing@acme.com', NULL, '550e8400-e29b-41d4-a716-446655440003', DATE_SUB(NOW(), INTERVAL 6 MONTH)),
('770e8400-e29b-41d4-a716-446655440001', 'TechCorp Solutions', 'techcorp-solutions', 'enterprise', 200, 100, 1, 'active', 'finance@techcorp.com', NULL, '550e8400-e29b-41d4-a716-446655440004', DATE_SUB(NOW(), INTERVAL 1 YEAR)),
('770e8400-e29b-41d4-a716-446655440002', 'Personal Projects', 'personal-projects', 'free', 3, 1, 0, 'active', 'john@example.com', NULL, '550e8400-e29b-41d4-a716-446655440002', DATE_SUB(NOW(), INTERVAL 3 MONTH)),
('770e8400-e29b-41d4-a716-446655440003', 'StartupXYZ', 'startupxyz', 'starter', 10, 5, 0, 'active', 'hello@startupxyz.io', NULL, '550e8400-e29b-41d4-a716-446655440000', DATE_SUB(NOW(), INTERVAL 1 MONTH)),
('770e8400-e29b-41d4-a716-446655440004', 'Suspended Company', 'suspended-company', 'pro', 50, 20, 1, 'suspended', 'billing@suspended.com', NULL, '550e8400-e29b-41d4-a716-446655440002', DATE_SUB(NOW(), INTERVAL 2 MONTH));

-- Organization Members
INSERT INTO `organization_members` (`id`, `organization_id`, `user_id`, `role`, `created_at`) VALUES
('880e8400-e29b-41d4-a716-446655440000', '770e8400-e29b-41d4-a716-446655440000', '550e8400-e29b-41d4-a716-446655440003', 'owner', DATE_SUB(NOW(), INTERVAL 6 MONTH)),
('880e8400-e29b-41d4-a716-446655440001', '770e8400-e29b-41d4-a716-446655440001', '550e8400-e29b-41d4-a716-446655440004', 'owner', DATE_SUB(NOW(), INTERVAL 1 YEAR)),
('880e8400-e29b-41d4-a716-446655440002', '770e8400-e29b-41d4-a716-446655440002', '550e8400-e29b-41d4-a716-446655440002', 'owner', DATE_SUB(NOW(), INTERVAL 3 MONTH)),
('880e8400-e29b-41d4-a716-446655440003', '770e8400-e29b-41d4-a716-446655440003', '550e8400-e29b-41d4-a716-446655440000', 'owner', DATE_SUB(NOW(), INTERVAL 1 MONTH)),
('880e8400-e29b-41d4-a716-446655440004', '770e8400-e29b-41d4-a716-446655440004', '550e8400-e29b-41d4-a716-446655440002', 'owner', DATE_SUB(NOW(), INTERVAL 2 MONTH));

-- Subscriptions
INSERT INTO `subscriptions` (`id`, `organization_id`, `plan_id`, `status`, `current_period_start`, `current_period_end`, `canceled_at`, `payment_provider`, `trial_ends_at`, `created_at`) VALUES
('990e8400-e29b-41d4-a716-446655440000', '770e8400-e29b-41d4-a716-446655440000', '660e8400-e29b-41d4-a716-446655440002', 'active', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_ADD(NOW(), INTERVAL 15 DAY), NULL, 'stripe', NULL, DATE_SUB(NOW(), INTERVAL 6 MONTH)),
('990e8400-e29b-41d4-a716-446655440001', '770e8400-e29b-41d4-a716-446655440001', '660e8400-e29b-41d4-a716-446655440003', 'active', DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_ADD(NOW(), INTERVAL 25 DAY), NULL, 'stripe', NULL, DATE_SUB(NOW(), INTERVAL 1 YEAR)),
('990e8400-e29b-41d4-a716-446655440002', '770e8400-e29b-41d4-a716-446655440002', '660e8400-e29b-41d4-a716-446655440000', 'active', DATE_SUB(NOW(), INTERVAL 90 DAY), DATE_ADD(NOW(), INTERVAL 275 DAY), NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 3 MONTH)),
('990e8400-e29b-41d4-a716-446655440003', '770e8400-e29b-41d4-a716-446655440003', '660e8400-e29b-41d4-a716-446655440001', 'active', DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_ADD(NOW(), INTERVAL 20 DAY), NULL, 'stripe', DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 1 MONTH)),
('990e8400-e29b-41d4-a716-446655440004', '770e8400-e29b-41d4-a716-446655440004', '660e8400-e29b-41d4-a716-446655440002', 'canceled', DATE_SUB(NOW(), INTERVAL 45 DAY), DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(NOW(), INTERVAL 20 DAY), 'stripe', NULL, DATE_SUB(NOW(), INTERVAL 2 MONTH));

-- Payments
INSERT INTO `payments` (`id`, `organization_id`, `subscription_id`, `amount_cents`, `currency`, `status`, `payment_provider`, `payment_provider_payment_id`, `invoice_url`, `receipt_url`, `failure_reason`, `created_at`) VALUES
('aa0e8400-e29b-41d4-a716-446655440000', '770e8400-e29b-41d4-a716-446655440000', '990e8400-e29b-41d4-a716-446655440000', 2900, 'USD', 'completed', 'stripe', 'pi_1234567890', 'https://stripe.com/invoice/inv_1', 'https://stripe.com/receipt/1', NULL, DATE_SUB(NOW(), INTERVAL 15 DAY)),
('aa0e8400-e29b-41d4-a716-446655440001', '770e8400-e29b-41d4-a716-446655440000', '990e8400-e29b-41d4-a716-446655440000', 2900, 'USD', 'completed', 'stripe', 'pi_1234567891', 'https://stripe.com/invoice/inv_2', 'https://stripe.com/receipt/2', NULL, DATE_SUB(NOW(), INTERVAL 45 DAY)),
('aa0e8400-e29b-41d4-a716-446655440002', '770e8400-e29b-41d4-a716-446655440001', '990e8400-e29b-41d4-a716-446655440001', 9900, 'USD', 'completed', 'stripe', 'pi_1234567892', 'https://stripe.com/invoice/inv_3', 'https://stripe.com/receipt/3', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
('aa0e8400-e29b-41d4-a716-446655440003', '770e8400-e29b-41d4-a716-446655440001', '990e8400-e29b-41d4-a716-446655440001', 9900, 'USD', 'completed', 'stripe', 'pi_1234567893', 'https://stripe.com/invoice/inv_4', 'https://stripe.com/receipt/4', NULL, DATE_SUB(NOW(), INTERVAL 35 DAY)),
('aa0e8400-e29b-41d4-a716-446655440004', '770e8400-e29b-41d4-a716-446655440003', '990e8400-e29b-41d4-a716-446655440003', 1000, 'USD', 'completed', 'stripe', 'pi_1234567894', 'https://stripe.com/invoice/inv_5', 'https://stripe.com/receipt/5', NULL, DATE_SUB(NOW(), INTERVAL 10 DAY)),
('aa0e8400-e29b-41d4-a716-446655440005', '770e8400-e29b-41d4-a716-446655440000', '990e8400-e29b-41d4-a716-446655440000', 2900, 'USD', 'refunded', 'stripe', 'pi_1234567895', 'https://stripe.com/invoice/inv_6', 'https://stripe.com/receipt/6', NULL, DATE_SUB(NOW(), INTERVAL 75 DAY)),
('aa0e8400-e29b-41d4-a716-446655440006', '770e8400-e29b-41d4-a716-446655440004', '990e8400-e29b-41d4-a716-446655440004', 2900, 'USD', 'failed', 'stripe', 'pi_1234567896', NULL, NULL, 'Card declined by issuer', DATE_SUB(NOW(), INTERVAL 20 DAY));

-- Monitors
INSERT INTO `monitors` (`id`, `organization_id`, `name`, `type`, `url`, `method`, `interval_seconds`, `timeout_seconds`, `expected_status_code`, `follow_redirects`, `verify_ssl`, `status`, `last_checked_at`, `consecutive_failures`, `consecutive_successes`, `created_at`) VALUES
('bb0e8400-e29b-41d4-a716-446655440000', '770e8400-e29b-41d4-a716-446655440000', 'Acme Website', 'http', 'https://acme.com', 'GET', 60, 30, 200, 1, 1, 'up', NOW(), 0, 150, DATE_SUB(NOW(), INTERVAL 5 MONTH)),
('bb0e8400-e29b-41d4-a716-446655440001', '770e8400-e29b-41d4-a716-446655440000', 'Acme API', 'http', 'https://api.acme.com/health', 'GET', 60, 30, 200, 1, 1, 'up', NOW(), 0, 200, DATE_SUB(NOW(), INTERVAL 5 MONTH)),
('bb0e8400-e29b-41d4-a716-446655440002', '770e8400-e29b-41d4-a716-446655440001', 'TechCorp Main Site', 'http', 'https://techcorp.com', 'GET', 60, 30, 200, 1, 1, 'up', NOW(), 0, 500, DATE_SUB(NOW(), INTERVAL 1 YEAR)),
('bb0e8400-e29b-41d4-a716-446655440003', '770e8400-e29b-41d4-a716-446655440001', 'TechCorp Database', 'tcp', 'db.techcorp.com:5432', NULL, 300, 10, NULL, 0, 0, 'up', NOW(), 0, 1000, DATE_SUB(NOW(), INTERVAL 1 YEAR)),
('bb0e8400-e29b-41d4-a716-446655440004', '770e8400-e29b-41d4-a716-446655440002', 'Personal Blog', 'http', 'https://johnsblog.com', 'GET', 300, 30, 200, 1, 1, 'down', DATE_SUB(NOW(), INTERVAL 2 HOUR), 5, 0, DATE_SUB(NOW(), INTERVAL 3 MONTH)),
('bb0e8400-e29b-41d4-a716-446655440005', '770e8400-e29b-41d4-a716-446655440003', 'StartupXYZ Landing', 'http', 'https://startupxyz.io', 'GET', 60, 30, 200, 1, 1, 'up', NOW(), 0, 50, DATE_SUB(NOW(), INTERVAL 1 MONTH));

-- Status Pages
INSERT INTO `status_pages` (`id`, `organization_id`, `slug`, `title`, `description`, `is_public`, `created_at`) VALUES
('cc0e8400-e29b-41d4-a716-446655440000', '770e8400-e29b-41d4-a716-446655440000', 'acme-status', 'Acme Corporation Status', 'Real-time status of Acme services', 1, DATE_SUB(NOW(), INTERVAL 5 MONTH)),
('cc0e8400-e29b-41d4-a716-446655440001', '770e8400-e29b-41d4-a716-446655440001', 'techcorp-status', 'TechCorp Solutions Status', 'System status for TechCorp', 1, DATE_SUB(NOW(), INTERVAL 1 YEAR));

-- Status Page Monitors
INSERT INTO `status_page_monitor` (`status_page_id`, `monitor_id`, `display_order`, `created_at`) VALUES
('cc0e8400-e29b-41d4-a716-446655440000', 'bb0e8400-e29b-41d4-a716-446655440000', 1, DATE_SUB(NOW(), INTERVAL 5 MONTH)),
('cc0e8400-e29b-41d4-a716-446655440000', 'bb0e8400-e29b-41d4-a716-446655440001', 2, DATE_SUB(NOW(), INTERVAL 5 MONTH)),
('cc0e8400-e29b-41d4-a716-446655440001', 'bb0e8400-e29b-41d4-a716-446655440002', 1, DATE_SUB(NOW(), INTERVAL 1 YEAR)),
('cc0e8400-e29b-41d4-a716-446655440001', 'bb0e8400-e29b-41d4-a716-446655440003', 2, DATE_SUB(NOW(), INTERVAL 1 YEAR));

-- Check Results (sample data)
INSERT INTO `check_results` (`id`, `monitor_id`, `status`, `response_time_ms`, `status_code`, `error_message`, `checked_at`) VALUES
('dd0e8400-e29b-41d4-a716-446655440000', 'bb0e8400-e29b-41d4-a716-446655440000', 'success', 125, 200, NULL, NOW()),
('dd0e8400-e29b-41d4-a716-446655440001', 'bb0e8400-e29b-41d4-a716-446655440001', 'success', 89, 200, NULL, NOW()),
('dd0e8400-e29b-41d4-a716-446655440002', 'bb0e8400-e29b-41d4-a716-446655440002', 'success', 234, 200, NULL, NOW()),
('dd0e8400-e29b-41d4-a716-446655440003', 'bb0e8400-e29b-41d4-a716-446655440003', 'success', 15, NULL, NULL, NOW()),
('dd0e8400-e29b-41d4-a716-446655440004', 'bb0e8400-e29b-41d4-a716-446655440004', 'failure', NULL, NULL, 'Connection timeout', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
('dd0e8400-e29b-41d4-a716-446655440005', 'bb0e8400-e29b-41d4-a716-446655440005', 'success', 456, 200, NULL, NOW());

-- Incidents (sample data)
INSERT INTO `incidents` (`id`, `organization_id`, `monitor_id`, `title`, `description`, `status`, `started_at`, `resolved_at`, `duration_seconds`, `created_at`) VALUES
('ee0e8400-e29b-41d4-a716-446655440000', '770e8400-e29b-41d4-a716-446655440002', 'bb0e8400-e29b-41d4-a716-446655440004', 'Personal Blog Down', 'Website is not responding', 'open', DATE_SUB(NOW(), INTERVAL 2 HOUR), NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
('ee0e8400-e29b-41d4-a716-446655440001', '770e8400-e29b-41d4-a716-446655440000', 'bb0e8400-e29b-41d4-a716-446655440000', 'Acme Website Brief Outage', 'Temporary connectivity issue', 'resolved', DATE_SUB(NOW(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY), 3600, DATE_SUB(NOW(), INTERVAL 7 DAY));

-- Maintenance Windows (sample data)
INSERT INTO `maintenance_windows` (`id`, `organization_id`, `title`, `description`, `starts_at`, `ends_at`, `affected_monitors`, `status`, `created_by`, `created_at`) VALUES
('ff0e8400-e29b-41d4-a716-446655440000', '770e8400-e29b-41d4-a716-446655440001', 'Database Migration', 'Scheduled database maintenance', DATE_ADD(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 1 DAY INTERVAL 2 HOUR), '["bb0e8400-e29b-41d4-a716-446655440003"]', 'scheduled', '550e8400-e29b-41d4-a716-446655440004', NOW()),
('ff0e8400-e29b-41d4-a716-446655440001', '770e8400-e29b-41d4-a716-446655440000', 'Server Updates', 'Security patch deployment', DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY INTERVAL 30 MINUTE), '["bb0e8400-e29b-41d4-a716-446655440000", "bb0e8400-e29b-41d4-a716-446655440001"]', 'completed', '550e8400-e29b-41d4-a716-446655440003', DATE_SUB(NOW(), INTERVAL 6 DAY));

-- Migrations tracking
INSERT INTO `migrations` (`migration`, `batch`) VALUES
('2024_01_15_000000_create_users_table', 1),
('2024_01_15_000001_create_organizations_table', 1),
('2024_01_15_000002_create_organization_members_table', 1),
('2024_01_15_000003_create_plans_table', 1),
('2024_01_15_000004_create_subscriptions_table', 1),
('2024_01_15_000005_create_payments_table', 1),
('2024_01_15_000006_create_monitors_table', 1),
('2024_01_15_000007_create_notification_channels_table', 1),
('2024_01_15_000008_create_check_results_table', 1),
('2024_01_15_000009_create_incidents_table', 1),
('2024_01_15_000010_create_incident_updates_table', 1),
('2024_01_15_000011_create_status_pages_table', 1),
('2024_01_15_000012_create_monitor_notification_channel_table', 1),
('2024_01_15_000013_create_status_page_monitor_table', 1),
('2024_01_15_000014_create_maintenance_windows_table', 1),
('2024_01_15_000015_create_response_time_alerts_table', 1),
('2024_01_15_000016_add_config_to_monitors_table', 1);

-- =====================================================
-- VIEWS FOR ADMIN REPORTING
-- =====================================================

-- View: Organization Billing Summary
CREATE OR REPLACE VIEW `v_organization_billing_summary` AS
SELECT 
    o.id AS organization_id,
    o.name AS organization_name,
    o.slug AS organization_slug,
    o.status AS organization_status,
    o.billing_email,
    p.name AS plan_name,
    p.price_cents AS plan_price_cents,
    s.status AS subscription_status,
    s.current_period_start,
    s.current_period_end,
    s.canceled_at,
    COUNT(DISTINCT m.id) AS monitor_count,
    COUNT(DISTINCT om.user_id) AS member_count,
    COALESCE(SUM(py.amount_cents), 0) AS total_paid_cents,
    MAX(py.created_at) AS last_payment_date
FROM organizations o
LEFT JOIN subscriptions s ON o.id = s.organization_id
LEFT JOIN plans p ON s.plan_id = p.id
LEFT JOIN monitors m ON o.id = m.organization_id
LEFT JOIN organization_members om ON o.id = om.organization_id
LEFT JOIN payments py ON o.id = py.organization_id AND py.status = 'completed'
GROUP BY o.id, o.name, o.slug, o.status, o.billing_email, p.name, p.price_cents, s.status, s.current_period_start, s.current_period_end, s.canceled_at;

-- View: Monthly Revenue Report
CREATE OR REPLACE VIEW `v_monthly_revenue` AS
SELECT 
    DATE_FORMAT(created_at, '%Y-%m') AS month,
    COUNT(*) AS payment_count,
    SUM(amount_cents) / 100 AS total_revenue_usd,
    COUNT(DISTINCT organization_id) AS paying_organizations
FROM payments
WHERE status = 'completed'
GROUP BY DATE_FORMAT(created_at, '%Y-%m')
ORDER BY month DESC;

-- View: Subscription Overview
CREATE OR REPLACE VIEW `v_subscription_overview` AS
SELECT 
    p.name AS plan_name,
    s.status AS subscription_status,
    COUNT(*) AS count,
    SUM(p.price_cents) / 100 AS monthly_recurring_revenue_usd
FROM subscriptions s
JOIN plans p ON s.plan_id = p.id
GROUP BY p.name, s.status;

-- =====================================================
-- STORED PROCEDURES FOR ADMIN OPERATIONS
-- =====================================================

DELIMITER //

-- Procedure: Get organization billing details
CREATE PROCEDURE `sp_get_organization_billing`(
    IN org_id CHAR(36)
)
BEGIN
    SELECT 
        o.*,
        p.name AS plan_name,
        p.price_cents AS plan_price,
        s.status AS subscription_status,
        s.current_period_end,
        s.canceled_at
    FROM organizations o
    LEFT JOIN subscriptions s ON o.id = s.organization_id
    LEFT JOIN plans p ON s.plan_id = p.id
    WHERE o.id = org_id;
END //

-- Procedure: Suspend organization for non-payment
CREATE PROCEDURE `sp_suspend_organization`(
    IN org_id CHAR(36),
    IN reason TEXT
)
BEGIN
    UPDATE organizations 
    SET status = 'suspended',
        updated_at = NOW()
    WHERE id = org_id;
    
    SELECT CONCAT('Organization ', org_id, ' suspended. Reason: ', reason) AS result;
END //

-- Procedure: Reactivate organization
CREATE PROCEDURE `sp_reactivate_organization`(
    IN org_id CHAR(36)
)
BEGIN
    UPDATE organizations 
    SET status = 'active',
        updated_at = NOW()
    WHERE id = org_id;
    
    SELECT CONCAT('Organization ', org_id, ' reactivated.') AS result;
END //

-- Procedure: Get failed payments report
CREATE PROCEDURE `sp_get_failed_payments`(
    IN days_back INT
)
BEGIN
    SELECT 
        p.*,
        o.name AS organization_name,
        o.billing_email
    FROM payments p
    JOIN organizations o ON p.organization_id = o.id
    WHERE p.status = 'failed'
        AND p.created_at >= DATE_SUB(NOW(), INTERVAL days_back DAY)
    ORDER BY p.created_at DESC;
END //

-- Procedure: Grant complimentary subscription
CREATE PROCEDURE `sp_grant_complimentary_subscription`(
    IN org_id CHAR(36),
    IN plan_slug VARCHAR(255),
    IN months INT
)
BEGIN
    DECLARE plan_id_val CHAR(36);
    DECLARE new_sub_id CHAR(36);
    
    SELECT id INTO plan_id_val FROM plans WHERE slug = plan_slug;
    SET new_sub_id = UUID();
    
    -- Cancel existing subscription
    UPDATE subscriptions 
    SET status = 'canceled',
        canceled_at = NOW()
    WHERE organization_id = org_id 
        AND status IN ('active', 'trialing');
    
    -- Create new complimentary subscription
    INSERT INTO subscriptions (
        id, organization_id, plan_id, status, 
        current_period_start, current_period_end,
        created_at
    ) VALUES (
        new_sub_id, org_id, plan_id_val, 'active',
        NOW(), DATE_ADD(NOW(), INTERVAL months MONTH),
        NOW()
    );
    
    -- Update organization
    UPDATE organizations 
    SET plan = plan_slug,
        updated_at = NOW()
    WHERE id = org_id;
    
    SELECT new_sub_id AS subscription_id;
END //

DELIMITER ;

-- =====================================================
-- END OF DATABASE DUMP
-- =====================================================
