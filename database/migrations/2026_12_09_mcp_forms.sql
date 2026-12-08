-- 2026_12_09_mcp_forms.sql — MCP Dynamic Form Generator (PRD 5.13)
-- form_templates / form_submissions already exist. This adds:
--   * a personal MCP access token per user (only its SHA-256 hash is stored), so the MCP
--     server acts as that user with the same permissions as the web app;
--   * one response per client per form.

ALTER TABLE `users`
    ADD COLUMN IF NOT EXISTS `mcp_token_hash` CHAR(64) DEFAULT NULL
        COMMENT 'SHA-256 of the personal MCP access token' AFTER `password`,
    ADD UNIQUE INDEX IF NOT EXISTS `uq_users_mcp_token_hash` (`mcp_token_hash`);

ALTER TABLE `form_submissions`
    ADD UNIQUE INDEX IF NOT EXISTS `uq_form_submissions_form_client` (`form_template_id`, `client_id`);
