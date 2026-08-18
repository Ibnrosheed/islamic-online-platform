-- ============================================================
-- Migration 011: Migration Tracking Table
-- Project  : Islamic Online Learning Platform
-- ============================================================
-- This table tracks which migrations have been executed.
-- Run this FIRST before other migrations in any environment.
USE `islamic_learning_platform`;

CREATE TABLE IF NOT EXISTS `migrations` (
    `id`         SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `filename`   VARCHAR(200)      NOT NULL,
    `batch`      SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `executed_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_migrations_filename` (`filename`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Migration execution tracker';
