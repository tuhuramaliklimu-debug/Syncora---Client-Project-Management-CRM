-- =============================================================================
-- Migration: Invoices module (2026-12-03)
--
-- Additive only — no existing columns, rows or financial data are dropped or
-- modified. Safe to run more than once (MariaDB IF NOT EXISTS).
--
--   mysql -uroot -P4306 syncora < database/migrations/2026_12_03_invoices_upgrade.sql
-- =============================================================================

-- invoices: keep the tax rate (so edits don't drift from rounding) and the author
ALTER TABLE `invoices`
    ADD COLUMN IF NOT EXISTS `tax_rate` DECIMAL(5, 2) NOT NULL DEFAULT 0.00
        COMMENT 'Tax percentage applied to subtotal' AFTER `subtotal`,
    ADD COLUMN IF NOT EXISTS `created_by` INT UNSIGNED DEFAULT NULL
        COMMENT 'Freelancer who issued the invoice' AFTER `notes`,
    ADD INDEX IF NOT EXISTS `idx_invoices_issue_date` (`issue_date`),
    ADD INDEX IF NOT EXISTS `idx_invoices_created_by` (`created_by`);

ALTER TABLE `invoices`
    ADD CONSTRAINT `fk_invoices_created_by` FOREIGN KEY IF NOT EXISTS (`created_by`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- Backfill tax_rate for any invoices created before this migration
UPDATE `invoices`
SET `tax_rate` = ROUND(`tax` / `subtotal` * 100, 2)
WHERE `tax_rate` = 0 AND `tax` > 0 AND `subtotal` > 0;

-- payments: who recorded the payment
ALTER TABLE `payments`
    ADD COLUMN IF NOT EXISTS `recorded_by` INT UNSIGNED DEFAULT NULL
        COMMENT 'User who recorded the payment' AFTER `notes`,
    ADD INDEX IF NOT EXISTS `idx_payments_recorded_by` (`recorded_by`);

ALTER TABLE `payments`
    ADD CONSTRAINT `fk_payments_recorded_by` FOREIGN KEY IF NOT EXISTS (`recorded_by`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
