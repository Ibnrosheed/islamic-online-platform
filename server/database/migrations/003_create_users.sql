-- ============================================================
-- Migration 003: Users (Core Identity Table)
-- Project  : Islamic Online Learning Platform
-- ============================================================
USE `islamic_learning_platform`;

-- ------------------------------------------------
-- TABLE: users
-- Central identity table for ALL system users.
-- Authentication fields will be populated in Phase 5.
-- Soft-deletion via deleted_at for data preservation.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id`                    BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `role_id`               TINYINT UNSIGNED NOT NULL,
    `first_name`            VARCHAR(80)      NOT NULL,
    `last_name`             VARCHAR(80)      NOT NULL,
    `email`                 VARCHAR(191)     NOT NULL COMMENT 'Login identifier, must be unique',
    `phone`                 VARCHAR(30)      NULL,
    `password_hash`         VARCHAR(255)     NOT NULL DEFAULT '' COMMENT 'Argon2id/bcrypt hash; never plain text',
    `avatar`                VARCHAR(500)     NULL     COMMENT 'Relative path or CDN URL',
    `status`                ENUM('ACTIVE','INACTIVE','SUSPENDED')
                                             NOT NULL DEFAULT 'INACTIVE'
                                             COMMENT 'INACTIVE = pending email verification',
    `email_verified`        TINYINT(1)       NOT NULL DEFAULT 0,
    `email_verified_at`     DATETIME         NULL,
    `last_login_at`         DATETIME         NULL,
    `last_login_ip`         VARCHAR(45)      NULL     COMMENT 'IPv4 or IPv6',
    `password_changed_at`   DATETIME         NULL,
    `force_password_change` TINYINT(1)       NOT NULL DEFAULT 0,
    `created_at`            DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`            DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`            DATETIME         NULL     COMMENT 'Soft delete; NULL = not deleted',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_role_id`  (`role_id`),
    KEY `idx_users_status`   (`status`),
    KEY `idx_users_deleted`  (`deleted_at`),
    CONSTRAINT `fk_users_role`
        FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Core user identity. All roles share this table.';

-- ------------------------------------------------
-- Soft-delete rationale:
--   Users who have academic history (results, certificates,
--   submissions) must NEVER be hard-deleted. Soft deletion
--   preserves referential integrity while hiding the account.
-- ------------------------------------------------
