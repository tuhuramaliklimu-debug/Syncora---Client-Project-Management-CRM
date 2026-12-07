-- 2026_12_07_scope_ai_draft.sql — ScopeGuard AI estimator
-- Stores the latest AI-drafted estimate on each change request. Only the project's
-- freelancer sees it; nothing reaches the client until the freelancer sends an estimate.

ALTER TABLE `scope_requests`
    ADD COLUMN IF NOT EXISTS `ai_draft` TEXT DEFAULT NULL
        COMMENT 'Latest AI estimate draft (JSON) — freelancer-only' AFTER `deadline_after`,
    ADD COLUMN IF NOT EXISTS `ai_drafted_at` TIMESTAMP NULL DEFAULT NULL AFTER `ai_draft`;
