-- =============================================================================
-- Syncora — Files module upgrade (safe to re-run; MariaDB IF NOT EXISTS)
-- Extends the existing project_files table. No rows are deleted; only the
-- one-off backfill below touches existing ScopeGuard attachments.
-- Run: mysql -u root -P 4306 syncora < database/migrations/2026_12_04_files_module.sql
-- =============================================================================

ALTER TABLE `project_files`
    ADD COLUMN IF NOT EXISTS `category` VARCHAR(30) NOT NULL DEFAULT 'other' AFTER `file_type`,
    ADD COLUMN IF NOT EXISTS `description` VARCHAR(500) DEFAULT NULL AFTER `category`,
    ADD COLUMN IF NOT EXISTS `visibility` ENUM('private','shared') NOT NULL DEFAULT 'private' AFTER `description`,
    ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`,
    ADD INDEX IF NOT EXISTS `idx_project_files_category` (`category`),
    ADD INDEX IF NOT EXISTS `idx_project_files_visibility` (`visibility`),
    ADD INDEX IF NOT EXISTS `idx_project_files_created_at` (`created_at`);

-- ScopeGuard attachments were uploaded by the client, so both sides already see them:
-- file them under Requirements and mark them shared.
UPDATE `project_files` pf
JOIN `scope_requests` sr ON sr.attachment_file_id = pf.id
SET pf.category = 'requirements', pf.visibility = 'shared'
WHERE pf.category = 'other';
