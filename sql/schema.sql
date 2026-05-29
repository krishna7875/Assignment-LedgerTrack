-- LedgerTrack Database Schema Definition
-- Module 2: Database Design & Schema Creation

-- 1. Create Database
DROP DATABASE IF EXISTS `ledger_track`;
CREATE DATABASE `ledger_track` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ledger_track`;

-- 2. Create Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `login_id` VARCHAR(50) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `role` ENUM('super_admin', 'admin', 'audit_admin') NOT NULL,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Create Entries Table
CREATE TABLE IF NOT EXISTS `entries` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `account` VARCHAR(100) NOT NULL,
  `narration` TEXT NOT NULL,
  `currency` VARCHAR(3) NOT NULL DEFAULT 'USD',
  `credit` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `debit` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. Create Audit Logs Table
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `table_name` VARCHAR(50) NOT NULL,
  `record_id` INT UNSIGNED NOT NULL,
  `field_name` VARCHAR(50) NOT NULL,
  `old_value` TEXT NULL,
  `new_value` TEXT NULL,
  `changed_by` INT UNSIGNED NULL,
  `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 5. Foreign Key Constraints
ALTER TABLE `entries`
  ADD CONSTRAINT `fk_entries_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_logs_changed_by` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- 6. Indexes
-- NOTE: A unique index is automatically generated for `users.login_id` due to the UNIQUE constraint.
CREATE INDEX `idx_users_role` ON `users` (`role`);
CREATE INDEX `idx_entries_created_by` ON `entries` (`created_by`);
CREATE INDEX `idx_audit_logs_changed_by` ON `audit_logs` (`changed_by`);
CREATE INDEX `idx_audit_logs_record` ON `audit_logs` (`table_name`, `record_id`);

-- 7. DEMO DATA FOR ASSIGNMENT REVIEW
-- Seed users with BCrypt password hashes
-- Demo Credentials:
-- 1. Login: superadmin | Password: SuperAdmin@123 | Role: super_admin
-- 2. Login: admin      | Password: Admin@123      | Role: admin
-- 3. Login: auditadmin | Password: AuditAdmin@123 | Role: audit_admin

INSERT INTO `users` (`id`, `login_id`, `password_hash`, `full_name`, `role`, `created_at`) VALUES
(1, 'superadmin', '$2y$10$bz9Ewc2vqYJkuYWXxEAYbeax4udRSg9glyqJVaQog5IRkzl07Wpxm', 'Jane Doe (Super Admin)', 'super_admin', '2026-01-01 09:00:00'),
(2, 'admin', '$2y$10$ulCv7TUnl9oK3PUkQmVVB.mANxtydaHGg58na4upzXzKqf81caRfG', 'Alexander Pierce', 'admin', '2026-01-02 09:00:00'),
(3, 'auditadmin', '$2y$10$.bmGQe.iDOgj3jZjFMlWJOykeiODpnh8nod2vjN0UeNxHY.P0X6S2', 'Sarah Connor', 'audit_admin', '2026-01-03 09:00:00');

-- Seed financial entries across multiple months (Jan-May 2026) using multiple currencies
INSERT INTO `entries` (`id`, `account`, `narration`, `currency`, `credit`, `debit`, `created_by`, `created_at`) VALUES
(1, 'Client Invoice Payment', 'Received invoice payment from Acme Corp for Consulting services', 'USD', 5000.00, 0.00, 1, '2026-01-10 11:00:00'),
(2, 'Office Rent', 'Monthly office rental for HQ building - Q1 adjustment', 'USD', 0.00, 1200.00, 2, '2026-01-25 15:30:00'),
(3, 'Utility Bill', 'Electricity and water utility charges for Q1', 'INR', 0.00, 15000.00, 2, '2026-02-05 10:00:00'),
(4, 'Consulting Revenue', 'Software engineering advisory services for GlobalTech GmbH', 'EUR', 4200.00, 0.00, 1, '2026-02-15 14:00:00'),
(5, 'Salary Payouts', 'Monthly employee salary roll payments', 'USD', 0.00, 8000.00, 2, '2026-02-28 17:00:00'),
(6, 'Marketing Expense', 'Google Ads campaign charges for product launch', 'USD', 0.00, 1500.00, 2, '2026-03-08 09:30:00'),
(7, 'Office Supplies', 'Purchase of paper, printing ink, and stationery items', 'EUR', 0.00, 320.00, 1, '2026-03-20 11:15:00'),
(8, 'Client Invoice Payment', 'Received payment for project milestone 1 from Delta Ltd', 'USD', 6200.00, 0.00, 2, '2026-04-05 13:45:00'),
(9, 'Bank Interest Credit', 'Quarterly interest payment received on capital account', 'INR', 4500.00, 0.00, 1, '2026-04-18 16:00:00'),
(10, 'Web Hosting Charges', 'AWS cloud infrastructure monthly hosting charges', 'USD', 0.00, 450.00, 2, '2026-04-30 08:30:00'),
(11, 'Cash Deposit', 'Cash deposited to corporate current account', 'USD', 2500.00, 0.00, 2, '2026-05-12 10:00:00'),
(12, 'Office Equipment', 'Purchase of ergonomic office chairs for support team', 'INR', 0.00, 35000.00, 1, '2026-05-25 14:30:00');

-- Seed audit logs corresponding to changes in users and entries
INSERT INTO `audit_logs` (`id`, `table_name`, `record_id`, `field_name`, `old_value`, `new_value`, `changed_by`, `changed_at`) VALUES
(1, 'users', 2, 'full_name', 'General Admin', 'Alexander Pierce', 1, '2026-01-15 10:30:00'),
(2, 'users', 3, 'full_name', 'Auditor Admin', 'Sarah Connor', 1, '2026-01-20 14:15:00'),
(3, 'entries', 2, 'narration', 'Monthly office rental for HQ building', 'Monthly office rental for HQ building - Q1 adjustment', 2, '2026-01-26 16:45:00'),
(4, 'entries', 3, 'debit', '12000.00', '15000.00', 2, '2026-02-06 11:20:00'),
(5, 'entries', 4, 'currency', 'USD', 'EUR', 1, '2026-02-16 09:15:00'),
(6, 'entries', 4, 'credit', '4000.00', '4200.00', 1, '2026-02-16 09:15:00'),
(7, 'entries', 7, 'narration', 'Purchase of paper and office stationery', 'Purchase of paper, printing ink, and stationery items', 2, '2026-03-22 14:05:00'),
(8, 'entries', 10, 'debit', '400.00', '450.00', 2, '2026-05-02 10:10:00'),
(9, 'users', 3, 'role', 'admin', 'audit_admin', 1, '2026-05-10 11:30:00'),
(10, 'users', 3, 'password_hash', '[password hash changed]', '[password hash changed]', 1, '2026-05-10 11:30:00');
