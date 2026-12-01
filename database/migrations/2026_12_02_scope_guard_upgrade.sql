-- =============================================================================
-- Migration: ScopeGuard upgrade (2026-12-02)
--
-- Additive only — no existing columns, rows, project or financial data are
-- dropped or modified. Safe to run more than once (MariaDB IF NOT EXISTS).
--
-- Run against the Syncora database, e.g.:
--   mysql -uroot -P4306 syncora < database/migrations/2026_12_02_scope_guard_upgrade.sql
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 1. scope_requests: reason, attachment, workflow timestamps, decision snapshot
-- -----------------------------------------------------------------------------
-- created_at remains the submission timestamp.
ALTER TABLE `scope_requests`
    ADD COLUMN IF NOT EXISTS `reason` TEXT DEFAULT NULL
        COMMENT 'Why the client needs the change' AFTER `description`,
    ADD COLUMN IF NOT EXISTS `attachment_file_id` INT UNSIGNED DEFAULT NULL
        COMMENT 'Optional reference file (project_files.id)' AFTER `reason`,
    ADD COLUMN IF NOT EXISTS `reviewed_at` TIMESTAMP NULL DEFAULT NULL
        COMMENT 'First opened by the project freelancer' AFTER `status`,
    ADD COLUMN IF NOT EXISTS `estimated_at` TIMESTAMP NULL DEFAULT NULL
        COMMENT 'Latest estimate sent to the client' AFTER `reviewed_at`,
    ADD COLUMN IF NOT EXISTS `decided_at` TIMESTAMP NULL DEFAULT NULL AFTER `estimated_at`,
    ADD COLUMN IF NOT EXISTS `decided_by` INT UNSIGNED DEFAULT NULL
        COMMENT 'Client user who approved/rejected' AFTER `decided_at`,
    ADD COLUMN IF NOT EXISTS `decision_comment` TEXT DEFAULT NULL AFTER `decided_by`,
    ADD COLUMN IF NOT EXISTS `budget_before` DECIMAL(12, 2) DEFAULT NULL
        COMMENT 'Project budget at approval time' AFTER `decision_comment`,
    ADD COLUMN IF NOT EXISTS `deadline_before` DATE DEFAULT NULL AFTER `budget_before`,
    ADD COLUMN IF NOT EXISTS `budget_after` DECIMAL(12, 2) DEFAULT NULL AFTER `deadline_before`,
    ADD COLUMN IF NOT EXISTS `deadline_after` DATE DEFAULT NULL AFTER `budget_after`,
    ADD INDEX IF NOT EXISTS `idx_scope_requests_created_at` (`created_at`),
    ADD INDEX IF NOT EXISTS `idx_scope_requests_attachment` (`attachment_file_id`),
    ADD INDEX IF NOT EXISTS `idx_scope_requests_decided_by` (`decided_by`);

ALTER TABLE `scope_requests`
    ADD CONSTRAINT `fk_scope_requests_attachment` FOREIGN KEY IF NOT EXISTS (`attachment_file_id`)
        REFERENCES `project_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    ADD CONSTRAINT `fk_scope_requests_decided_by` FOREIGN KEY IF NOT EXISTS (`decided_by`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- -----------------------------------------------------------------------------
-- 2. notifications: in-app notifications (Syncora had no notification system)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL COMMENT 'Recipient',
    `type` VARCHAR(50) NOT NULL COMMENT 'e.g. scope_submitted, scope_estimated',
    `title` VARCHAR(200) NOT NULL,
    `message` VARCHAR(500) DEFAULT NULL,
    `link` VARCHAR(255) DEFAULT NULL COMMENT 'App-relative path, e.g. scope-guard/view?id=1',
    `entity_type` VARCHAR(50) DEFAULT NULL,
    `entity_id` INT UNSIGNED DEFAULT NULL,
    `read_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_notifications_user_read` (`user_id`, `read_at`),
    INDEX `idx_notifications_entity` (`entity_type`, `entity_id`),
    CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
