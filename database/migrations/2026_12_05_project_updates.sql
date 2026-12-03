-- =============================================================================
-- Syncora — Project progress updates (safe to re-run)
-- A freelancer posts a dated status report on a project: % done, what is
-- pending, how the work is going, and an overall health flag. The latest
-- update's % is also written to projects.progress.
-- Run: mysql -u root -P 4306 syncora < database/migrations/2026_12_05_project_updates.sql
-- =============================================================================

CREATE TABLE IF NOT EXISTS `project_updates` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `project_id` INT UNSIGNED NOT NULL,
    `user_id`    INT UNSIGNED NOT NULL COMMENT 'Freelancer/admin who posted it',
    `progress`   DECIMAL(5, 2) NOT NULL COMMENT 'Percent done at the time of the update',
    `health`     ENUM('on_track', 'at_risk', 'delayed') NOT NULL DEFAULT 'on_track',
    `summary`    TEXT NOT NULL COMMENT 'How the work is going',
    `pending`    TEXT DEFAULT NULL COMMENT 'What is still left to do',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_project_updates_project` (`project_id`, `created_at`),
    CONSTRAINT `fk_project_updates_project` FOREIGN KEY (`project_id`)
        REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_project_updates_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
