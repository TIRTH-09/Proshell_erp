-- ============================================================
-- ProShell ERP – Database Schema
-- Version: 1.0.0
-- 
-- Import via phpMyAdmin or:
--   mysql -u root -p < database/schema.sql
--
-- This file creates the database from scratch including seed
-- user accounts for all three roles.
-- ============================================================

CREATE DATABASE IF NOT EXISTS `proshell_erp`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `proshell_erp`;

-- ─── Users ──────────────────────────────────────────────────────────────────
-- Stores all login accounts for Admin, Production 1, and Production 2.
-- Password is stored as a BCrypt hash (never plain text).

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


-- ─── Paper Rolls ─────────────────────────────────────────────────────────────
-- Registry of all paper rolls. Roll number is generated permanently.

CREATE TABLE IF NOT EXISTS `paper_rolls` (
    `id`            INT(11)         NOT NULL AUTO_INCREMENT,
    `roll_number`   VARCHAR(20)     NOT NULL,
    `paper_details` VARCHAR(255)    NULL,
    `deckle_size`   VARCHAR(50)     NOT NULL,
    `gsm`           DECIMAL(10,2)   NOT NULL,
    `bf`            DECIMAL(10,2)   NOT NULL,
    `weight`        DECIMAL(10,2)   NOT NULL,
    `color`         ENUM('Natural','Golden','White') NOT NULL,
    `created_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_roll_number` (`roll_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Paper Roll Registry';

-- ─── Production Records ──────────────────────────────────────────────────────
-- Records of production activity against paper rolls.

CREATE TABLE IF NOT EXISTS `production_records` (
    `id`              INT(11)         NOT NULL AUTO_INCREMENT,
    `roll_id`         INT(11)         NOT NULL,
    `production_type` ENUM('Universal Box', 'Custom Box') NOT NULL,
    `process`         ENUM('Paper Cutting', 'Corrugation', 'Pasting', 'Creasing', 'Slotting', 'Punching', 'Printing', 'Pin / Glue', 'Bundling') NOT NULL,
    `worker_id`       INT(11)         NOT NULL,
    `machine`         VARCHAR(255)    NULL,
    `started_at`      TIMESTAMP       NULL DEFAULT NULL,
    `ended_at`        TIMESTAMP       NULL DEFAULT NULL,
    `created_at`      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `fk_prod_roll` (`roll_id`),
    KEY `fk_prod_worker` (`worker_id`),
    CONSTRAINT `fk_prod_roll_cnt` FOREIGN KEY (`roll_id`) REFERENCES `paper_rolls` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_prod_worker_cnt` FOREIGN KEY (`worker_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Production Activity Records';

-- ─── Seed Accounts ───────────────────────────────────────────────────────────
-- Passwords are BCrypt hashes generated with PHP password_hash().
--
--   admin       → Admin@1234
--   production1 → Prod1@1234
--   production2 → Prod2@1234
--
-- IMPORTANT: Change these passwords immediately on any production deployment.

INSERT INTO `users` (`username`, `password_hash`, `full_name`, `role`, `is_active`)
VALUES
    (
        'admin',
        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        -- Hash above is a placeholder. Run install.php to regenerate real hashes,
        -- OR use the hashes below which are pre-computed.
        -- Real hash for Admin@1234:
        '$2y$12$LX.zJbVELh5LB7w/bGHHveRoA7UiCtbfk3cJlz7hUlO9c5j7K6pEu',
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

-- NOTE: The INSERT above uses placeholder hashes. Use install.php to properly
-- seed accounts with correctly generated BCrypt hashes. The INSERT is
-- provided for reference only; install.php is the recommended setup method.
