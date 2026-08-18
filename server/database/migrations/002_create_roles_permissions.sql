-- ============================================================
-- Migration 002: Roles & Permissions (RBAC Foundation)
-- Project  : Islamic Online Learning Platform
-- ============================================================
USE `islamic_learning_platform`;

-- ------------------------------------------------
-- TABLE: roles
-- Stores the four primary application roles.
-- Designed to allow future roles without schema changes.
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `roles` (
    `id`          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(50)      NOT NULL COMMENT 'Machine name e.g. SUPER_ADMIN',
    `label`       VARCHAR(100)     NOT NULL COMMENT 'Human readable label',
    `description` VARCHAR(255)     NULL,
    `is_system`   TINYINT(1)       NOT NULL DEFAULT 1 COMMENT '1 = system role, cannot be deleted',
    `created_at`  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Application roles (RBAC)';

-- ------------------------------------------------
-- TABLE: permissions
-- Granular permission registry.
-- Format: resource.action  e.g. courses.create
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `permissions` (
    `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(100)      NOT NULL COMMENT 'Dot-notation name e.g. users.view',
    `label`       VARCHAR(150)      NOT NULL COMMENT 'Human readable label',
    `group_name`  VARCHAR(50)       NOT NULL COMMENT 'Grouping e.g. users, courses, assessments',
    `description` VARCHAR(255)      NULL,
    `created_at`  DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_permissions_name` (`name`),
    KEY `idx_permissions_group` (`group_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Granular permission registry';

-- ------------------------------------------------
-- TABLE: role_permissions
-- Junction table: Role <-> Permission (many-to-many)
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `role_permissions` (
    `role_id`       TINYINT UNSIGNED  NOT NULL,
    `permission_id` SMALLINT UNSIGNED NOT NULL,
    `granted_at`    DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`role_id`, `permission_id`),
    CONSTRAINT `fk_rp_role`
        FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rp_permission`
        FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Role-Permission junction table';
