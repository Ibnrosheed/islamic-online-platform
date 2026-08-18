-- ============================================================
-- Migration 012: Authentication Token Tables
-- Project  : Islamic Online Learning Platform
-- ============================================================
USE `islamic_learning_platform`;

-- ------------------------------------------------
-- TABLE: refresh_tokens
-- Stores cryptographic hashes of issued refresh tokens.
-- Raw tokens are never persisted in the database.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `refresh_tokens` (
    `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      BIGINT UNSIGNED NOT NULL,
    `token_hash`   VARCHAR(64)     NOT NULL COMMENT 'SHA-256 hash of raw random token',
    `expires_at`   DATETIME        NOT NULL,
    `revoked_at`   DATETIME        NULL,
    `last_used_at` DATETIME        NULL,
    `created_ip`   VARCHAR(45)     NULL,
    `user_agent`   VARCHAR(500)    NULL,
    `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_refresh_tokens_hash` (`token_hash`),
    KEY `idx_refresh_tokens_user` (`user_id`),
    KEY `idx_refresh_tokens_expires` (`expires_at`),
    CONSTRAINT `fk_refresh_tokens_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Secure hashed refresh tokens with rotation and revocation';

-- ------------------------------------------------
-- TABLE: password_reset_tokens
-- Single-use password reset tokens (hashed with SHA-256).
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    BIGINT UNSIGNED NOT NULL,
    `token_hash` VARCHAR(64)     NOT NULL COMMENT 'SHA-256 hash of reset token',
    `expires_at` DATETIME        NOT NULL,
    `used_at`    DATETIME        NULL,
    `created_ip` VARCHAR(45)     NULL,
    `created_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_reset_tokens_hash` (`token_hash`),
    KEY `idx_reset_tokens_user` (`user_id`),
    KEY `idx_reset_tokens_expires` (`expires_at`),
    CONSTRAINT `fk_reset_tokens_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Single-use hashed password reset tokens';

-- ------------------------------------------------
-- TABLE: email_verification_tokens
-- Single-use email verification tokens (hashed with SHA-256).
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `email_verification_tokens` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    BIGINT UNSIGNED NOT NULL,
    `token_hash` VARCHAR(64)     NOT NULL COMMENT 'SHA-256 hash of verification token',
    `expires_at` DATETIME        NOT NULL,
    `used_at`    DATETIME        NULL,
    `created_ip` VARCHAR(45)     NULL,
    `created_at` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_verify_tokens_hash` (`token_hash`),
    KEY `idx_verify_tokens_user` (`user_id`),
    KEY `idx_verify_tokens_expires` (`expires_at`),
    CONSTRAINT `fk_verify_tokens_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Single-use hashed email verification tokens';
