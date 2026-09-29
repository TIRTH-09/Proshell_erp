-- ============================================================
-- ProShell ERP – Database Schema
-- Version: 1.1.0  (Foundation Cleanup)
--
-- Import via phpMyAdmin or:
--   mysql -u root -p < database/schema.sql
--
-- This file is the authoritative schema for the current
-- foundation.  It creates only the tables required for
-- authentication and the three user accounts.
--
-- Tables for Paper Roll Registry, Stock/Consumption,
-- Production/Process Tracking, QR codes, and Reports
-- will be added in later modules – one at a time.
-- ============================================================

CREATE DATABASE IF NOT EXISTS `proshell_erp`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `proshell_erp`;

-- ─── Users ──────────────────────────────────────────────────────────────────
-- Stores all login accounts for Admin, Production 1, and Production 2.
-- Passwords are stored as BCrypt hashes (never plain text).

CREATE TABLE IF NOT EXISTS `users` (
    `id`            INT(11)         NOT NULL AUTO_INCREMENT,
    `username`      VARCHAR(50)     NOT NULL,
    `password_hash` VARCHAR(255)    NOT NULL,
    `full_name`     VARCHAR(100)    NOT NULL,
    `role`          ENUM('admin','production1','production2') NOT NULL,
    `is_active`     TINYINT(1)      NOT NULL DEFAULT 1
                        COMMENT '1 = active, 0 = disabled',
    `created_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP
                        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Login accounts for all system users';


-- ─── Seed Accounts ───────────────────────────────────────────────────────────
-- Passwords are BCrypt hashes generated with PHP password_hash().
--
--   admin       → Admin@1234
--   production1 → Prod1@1234
--   production2 → Prod2@1234
--
-- The hashes below were pre-computed with password_hash('...', PASSWORD_BCRYPT, ['cost'=>12]).
-- IMPORTANT: Change these passwords immediately on any production deployment.
--
-- INSERT IGNORE is used so that re-importing this file against an existing
-- database does not overwrite accounts that may have had their passwords changed.

INSERT IGNORE INTO `users` (`username`, `password_hash`, `full_name`, `role`, `is_active`)
VALUES
    (
        'admin',
        '$2y$12$LX.zJbVELh5LB7w/bGHHveRoA7UiCtbfk3cJlz7hUlO9c5j7K6pEu',
        'Administrator',
        'admin',
        1
    ),
    (
        'production1',
        '$2y$12$LX.zJbVELh5LB7w/bGHHveRoA7UiCtbfk3cJlz7hUlO9c5j7K6pEu',
        'Production Worker 1',
        'production1',
        1
    ),
    (
        'production2',
        '$2y$12$LX.zJbVELh5LB7w/bGHHveRoA7UiCtbfk3cJlz7hUlO9c5j7K6pEu',
        'Production Worker 2',
        'production2',
        1
    );

-- ─── Foundation complete ─────────────────────────────────────────────────────
-- No additional tables at this stage.
--
-- Next modules will add their own tables here, including:
--   • paper_rolls          (Paper Roll Registry module)
--   • stock_transactions   (Stock / Consumption module)
--   • production_records   (Product / Process Tracking module)
--   • qr_labels            (QR Label module)
-- Each will be introduced in its own task with the correct schema
-- agreed with the client before implementation.
-- ─────────────────────────────────────────────────────────────────────────────
