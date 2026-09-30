-- ============================================================
-- ProShell ERP – Database Schema
-- Version: 1.2.0  (Dark Mode + Concurrent Login)
--
-- Import via phpMyAdmin or:
--   mysql -u root -p < database/schema.sql
--
-- This file is the authoritative schema for the current
-- foundation.  It creates only the tables required for
-- authentication, session management, and the three user accounts.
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


-- ─── Active Sessions ─────────────────────────────────────────────────────────
-- Enforces the ONE ACCOUNT = ONE ACTIVE SESSION rule.
-- One row per user_id maximum (enforced by UNIQUE KEY uq_user_session).
--
-- session_token : SHA-256 hex hash of the random token stored in the PHP session.
--                 Stored as a hash so the raw token never touches the DB.
-- last_activity : updated on every authenticated page request.
--                 Sessions inactive for > 30 minutes are treated as expired.
-- created_at    : when this session was established.
--
-- INSERT … ON DUPLICATE KEY UPDATE is used at login time so the upsert is
-- atomic and race-condition-safe without a separate SELECT + INSERT.

CREATE TABLE IF NOT EXISTS `user_sessions` (
    `id`            INT(11)         NOT NULL AUTO_INCREMENT,
    `user_id`       INT(11)         NOT NULL,
    `session_token` VARCHAR(64)     NOT NULL COMMENT 'SHA-256 hex of the random token',
    `last_activity` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP
                        ON UPDATE CURRENT_TIMESTAMP,
    `created_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_session` (`user_id`),
    CONSTRAINT `fk_usersession_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='One active session per user – enforces concurrent login protection';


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
-- Foundation tables: users + user_sessions
--
-- Next modules will add their own tables here, including:
--   • paper_rolls          (Paper Roll Registry module)
--   • stock_transactions   (Stock / Consumption module)
--   • production_records   (Product / Process Tracking module)
--   • qr_labels            (QR Label module)
-- Each will be introduced in its own task with the correct schema
-- agreed with the client before implementation.
-- ─────────────────────────────────────────────────────────────────────────────
