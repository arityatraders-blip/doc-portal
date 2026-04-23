-- ============================================================
-- Manual Document Service Portal - Database Schema v1
-- ============================================================

SET NAMES utf8mb4;
SET foreign_key_checks = 0;

CREATE DATABASE IF NOT EXISTS `doc_portal`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `doc_portal`;

-- ── Users ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `users` (
  `id`           INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `firebase_uid` VARCHAR(128)     NOT NULL,
  `email`        VARCHAR(255)     NOT NULL,
  `name`         VARCHAR(200)     DEFAULT NULL,
  `wallet`       DECIMAL(10,2)    NOT NULL DEFAULT 0.00,
  `role`         ENUM('user','admin') NOT NULL DEFAULT 'user',
  `status`       ENUM('active','blocked') NOT NULL DEFAULT 'active',
  `created_at`   DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_firebase_uid` (`firebase_uid`),
  UNIQUE KEY `uq_email`        (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Wallet Transactions ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS `wallet_transactions` (
  `id`             INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `user_id`        INT UNSIGNED    NOT NULL,
  `type`           ENUM('credit','debit') NOT NULL,
  `amount`         DECIMAL(10,2)   NOT NULL,
  `balance_after`  DECIMAL(10,2)   NOT NULL,
  `description`    VARCHAR(500)    DEFAULT NULL,
  `reference_id`   VARCHAR(200)    DEFAULT NULL,
  `created_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id`     (`user_id`),
  KEY `idx_reference`   (`reference_id`),
  CONSTRAINT `fk_wt_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Razorpay Orders ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `razorpay_orders` (
  `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `user_id`         INT UNSIGNED    NOT NULL,
  `order_id`        VARCHAR(100)    NOT NULL,
  `amount`          INT             NOT NULL COMMENT 'paise',
  `currency`        VARCHAR(10)     NOT NULL DEFAULT 'INR',
  `status`          ENUM('created','paid','failed') NOT NULL DEFAULT 'created',
  `payment_id`      VARCHAR(100)    DEFAULT NULL,
  `razorpay_sig`    TEXT            DEFAULT NULL,
  `wallet_credited` TINYINT(1)      NOT NULL DEFAULT 0,
  `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_order_id`   (`order_id`),
  KEY    `idx_user_id`       (`user_id`),
  CONSTRAINT `fk_ro_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Services ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `services` (
  `id`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `slug`        VARCHAR(50)     NOT NULL,
  `name`        VARCHAR(100)    NOT NULL,
  `description` VARCHAR(300)    DEFAULT NULL,
  `price`       DECIMAL(10,2)   NOT NULL DEFAULT 50.00,
  `is_active`   TINYINT(1)      NOT NULL DEFAULT 1,
  `created_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Service Usage / Generations ───────────────────────────────
CREATE TABLE IF NOT EXISTS `service_generations` (
  `id`             INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `user_id`        INT UNSIGNED    NOT NULL,
  `service_id`     INT UNSIGNED    NOT NULL,
  `wt_id`          INT UNSIGNED    DEFAULT NULL COMMENT 'wallet_transactions.id',
  `input_data`     JSON            DEFAULT NULL,
  `idempotency_key` VARCHAR(100)   NOT NULL,
  `status`         ENUM('pending','complete','failed') NOT NULL DEFAULT 'pending',
  `created_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_idempotency` (`idempotency_key`),
  KEY `idx_user_id`    (`user_id`),
  KEY `idx_service_id` (`service_id`),
  CONSTRAINT `fk_sg_user`    FOREIGN KEY (`user_id`)    REFERENCES `users`(`id`)    ON DELETE CASCADE,
  CONSTRAINT `fk_sg_service` FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Admin Sessions ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `admin_sessions` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `token`      VARCHAR(128) NOT NULL,
  `ip`         VARCHAR(45)  DEFAULT NULL,
  `expires_at` DATETIME     NOT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_token`  (`token`),
  KEY          `idx_uid`  (`user_id`),
  CONSTRAINT `fk_as_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Seed: default services ────────────────────────────────────
INSERT IGNORE INTO `services` (`slug`,`name`,`description`,`price`,`is_active`) VALUES
('pan',     'PAN Card',  'Permanent Account Number card generator',  50.00, 1),
('aadhaar', 'Aadhaar',   'Aadhaar card generator',                   50.00, 0),
('dl',      'Driving Licence', 'Driving licence generator',          50.00, 0),
('voter',   'Voter ID',  'Voter identity card generator',            50.00, 0);

SET foreign_key_checks = 1;
