-- 2026_12_08_client_invites.sql — Invite a client to the portal by email
-- The freelancer clicks "Invite to portal"; the client opens the emailed link, sets a
-- password (or logs in) and is linked to the client record in one step.
-- Only a SHA-256 hash of the invite token is stored; the link expires after 7 days.

ALTER TABLE `clients`
    ADD COLUMN IF NOT EXISTS `invite_token` CHAR(64) DEFAULT NULL
        COMMENT 'SHA-256 of the pending portal invite token' AFTER `client_user_id`,
    ADD COLUMN IF NOT EXISTS `invite_expires_at` DATETIME DEFAULT NULL AFTER `invite_token`,
    ADD UNIQUE INDEX IF NOT EXISTS `uq_clients_invite_token` (`invite_token`);
