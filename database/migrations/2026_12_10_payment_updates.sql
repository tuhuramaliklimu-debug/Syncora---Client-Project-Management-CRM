-- =============================================================================
-- Migration: Client payment updates (2026-12-10)
--
-- A client reports a mobile-banking payment (bKash / Nagad / Rocket) on their
-- invoice. It stays "pending" and changes no balances until the freelancer
-- confirms it; confirming creates a normal row in `payments` (linked by
-- payment_id). Rejecting keeps the report with the freelancer's reason.
--
-- Additive only. Safe to run more than once (IF NOT EXISTS).
--   mysql -uroot -P<port> syncora < database/migrations/2026_12_10_payment_updates.sql
-- =============================================================================

CREATE TABLE IF NOT EXISTS `payment_updates` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `invoice_id` INT UNSIGNED NOT NULL,
    `submitted_by` INT UNSIGNED NOT NULL COMMENT 'Client user who reported the payment',
    `amount` DECIMAL(12, 2) NOT NULL,
    `payment_date` DATE NOT NULL,
    `payment_method` VARCHAR(20) NOT NULL COMMENT 'bKash | Nagad | Rocket',
    `transaction_id` VARCHAR(50) NOT NULL COMMENT 'TrxID from the mobile-banking receipt',
    `sender_number` VARCHAR(20) DEFAULT NULL COMMENT 'Wallet number the client paid from',
    `note` TEXT DEFAULT NULL,
    `receipt_path` VARCHAR(255) DEFAULT NULL COMMENT 'Relative to storage/uploads',
    `receipt_name` VARCHAR(255) DEFAULT NULL,
    `receipt_mime` VARCHAR(100) DEFAULT NULL,
    `status` ENUM('pending', 'confirmed', 'rejected') NOT NULL DEFAULT 'pending',
    `review_note` VARCHAR(500) DEFAULT NULL COMMENT 'Reason given when rejected',
    `reviewed_by` INT UNSIGNED DEFAULT NULL,
    `reviewed_at` DATETIME DEFAULT NULL,
    `payment_id` INT UNSIGNED DEFAULT NULL COMMENT 'Payment created on confirmation',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_payment_updates_invoice_status` (`invoice_id`, `status`),
    INDEX `idx_payment_updates_trx` (`payment_method`, `transaction_id`),
    INDEX `idx_payment_updates_submitted_by` (`submitted_by`),
    CONSTRAINT `fk_payment_updates_invoice` FOREIGN KEY (`invoice_id`)
        REFERENCES `invoices` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_payment_updates_submitted_by` FOREIGN KEY (`submitted_by`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_payment_updates_reviewed_by` FOREIGN KEY (`reviewed_by`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_payment_updates_payment` FOREIGN KEY (`payment_id`)
        REFERENCES `payments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
