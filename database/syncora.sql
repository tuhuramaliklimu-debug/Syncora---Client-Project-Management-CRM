-- =============================================================================
-- Syncora Database Schema
-- System: Client & Project Management CRM
-- Database: MySQL / MariaDB (InnoDB, UTF-8 Unicode)
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 1. Database Creation
-- -----------------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `syncora`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `syncora`;

-- Temporarily disable foreign key checks for safe re-runs
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- 2. Core Tables
-- -----------------------------------------------------------------------------

-- -----------------------------------------------------------------------------
-- Table: users
-- Description: System accounts (Administrators, Freelancers, and Client portal logins)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `google_id` VARCHAR(100) DEFAULT NULL,
    `password` VARCHAR(255) DEFAULT NULL COMMENT 'Hashed via PHP password_hash() (nullable for OAuth logins)',
    `mcp_token_hash` CHAR(64) DEFAULT NULL COMMENT 'SHA-256 of the personal MCP access token',
    `role` ENUM('admin', 'freelancer', 'client', 'customer') NOT NULL DEFAULT 'freelancer',
    `phone` VARCHAR(30) DEFAULT NULL,
    `avatar` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_email` (`email`),
    INDEX `idx_users_google_id` (`google_id`),
    INDEX `idx_users_role` (`role`),
    INDEX `idx_users_status` (`status`),
    UNIQUE INDEX `uq_users_mcp_token_hash` (`mcp_token_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: clients
-- Description: Client profiles managed by freelancers/agencies
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `clients` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL COMMENT 'Freelancer / Owner ID',
    `client_user_id` INT UNSIGNED DEFAULT NULL COMMENT 'Optional linked user account for portal login',
    `invite_token` CHAR(64) DEFAULT NULL COMMENT 'SHA-256 of the pending portal invite token',
    `invite_expires_at` DATETIME DEFAULT NULL,
    `name` VARCHAR(100) NOT NULL,
    `company_name` VARCHAR(150) DEFAULT NULL,
    `email` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(30) DEFAULT NULL,
    `address` TEXT DEFAULT NULL,
    `website` VARCHAR(255) DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `status` ENUM('active', 'inactive', 'archived') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_clients_user_id` (`user_id`),
    INDEX `idx_clients_client_user_id` (`client_user_id`),
    UNIQUE INDEX `uq_clients_invite_token` (`invite_token`),
    INDEX `idx_clients_email` (`email`),
    INDEX `idx_clients_status` (`status`),
    CONSTRAINT `fk_clients_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_clients_client_user` FOREIGN KEY (`client_user_id`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: customers
-- Description: Customer / Contact directory (individual retail contacts or company contacts)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `customers` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL COMMENT 'Freelancer / Account Manager ID',
    `client_id` INT UNSIGNED DEFAULT NULL COMMENT 'Optional link to parent client organization',
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(30) DEFAULT NULL,
    `company` VARCHAR(150) DEFAULT NULL,
    `address` TEXT DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `status` ENUM('active', 'inactive', 'lead') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_customers_user_id` (`user_id`),
    INDEX `idx_customers_client_id` (`client_id`),
    INDEX `idx_customers_email` (`email`),
    INDEX `idx_customers_status` (`status`),
    CONSTRAINT `fk_customers_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_customers_client` FOREIGN KEY (`client_id`)
        REFERENCES `clients` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: projects
-- Description: Projects created by freelancers and assigned to clients
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `projects` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL COMMENT 'Freelancer / Owner ID',
    `client_id` INT UNSIGNED NOT NULL COMMENT 'Client organization / recipient',
    `customer_id` INT UNSIGNED DEFAULT NULL COMMENT 'Optional customer / primary contact ID',
    `title` VARCHAR(200) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `budget` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `start_date` DATE DEFAULT NULL,
    `deadline` DATE DEFAULT NULL,
    `status` ENUM('planning', 'in_progress', 'review', 'completed') NOT NULL DEFAULT 'planning',
    `progress` DECIMAL(5, 2) NOT NULL DEFAULT 0.00 COMMENT 'Progress percentage (0.00 to 100.00)',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_projects_user_id` (`user_id`),
    INDEX `idx_projects_client_id` (`client_id`),
    INDEX `idx_projects_customer_id` (`customer_id`),
    INDEX `idx_projects_status` (`status`),
    INDEX `idx_projects_deadline` (`deadline`),
    CONSTRAINT `fk_projects_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_projects_client` FOREIGN KEY (`client_id`)
        REFERENCES `clients` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_projects_customer` FOREIGN KEY (`customer_id`)
        REFERENCES `customers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: tasks
-- Description: Action items and work units under a project
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tasks` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `project_id` INT UNSIGNED DEFAULT NULL COMMENT 'Parent project (optional)',
    `assigned_to` INT UNSIGNED DEFAULT NULL COMMENT 'User ID assigned to complete this task',
    `title` VARCHAR(200) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `priority` ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
    `status` ENUM('to_do', 'in_progress', 'completed') NOT NULL DEFAULT 'to_do',
    `due_date` DATE DEFAULT NULL,
    `completed_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_tasks_project_id` (`project_id`),
    INDEX `idx_tasks_assigned_to` (`assigned_to`),
    INDEX `idx_tasks_priority` (`priority`),
    INDEX `idx_tasks_status` (`status`),
    INDEX `idx_tasks_due_date` (`due_date`),
    CONSTRAINT `fk_tasks_project` FOREIGN KEY (`project_id`)
        REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_tasks_assigned_user` FOREIGN KEY (`assigned_to`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. Extended CRM Modules (Full Syncora Architecture)
-- -----------------------------------------------------------------------------

-- -----------------------------------------------------------------------------
-- Table: leads
-- Description: Potential clients and sales pipeline before conversion
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `leads` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL COMMENT 'Freelancer / Owner ID',
    `client_id` INT UNSIGNED DEFAULT NULL COMMENT 'Associated client if converted',
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(30) DEFAULT NULL,
    `company` VARCHAR(150) DEFAULT NULL,
    `source` VARCHAR(100) DEFAULT NULL,
    `estimated_value` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `status` ENUM('new', 'contacted', 'discussion', 'proposal_sent', 'converted', 'rejected') NOT NULL DEFAULT 'new',
    `notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_leads_user_id` (`user_id`),
    INDEX `idx_leads_client_id` (`client_id`),
    INDEX `idx_leads_status` (`status`),
    CONSTRAINT `fk_leads_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_leads_client` FOREIGN KEY (`client_id`)
        REFERENCES `clients` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: milestones
-- Description: Major stages and deliverables within a project
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `milestones` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `project_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `target_date` DATE DEFAULT NULL,
    `status` ENUM('pending', 'in_progress', 'completed', 'overdue') NOT NULL DEFAULT 'pending',
    `completed_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_milestones_project_id` (`project_id`),
    INDEX `idx_milestones_status` (`status`),
    CONSTRAINT `fk_milestones_project` FOREIGN KEY (`project_id`)
        REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: scope_requests (ScopeGuard)
-- Description: Formal project change-requests submitted by clients
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `scope_requests` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `project_id` INT UNSIGNED NOT NULL,
    `requested_by` INT UNSIGNED NOT NULL COMMENT 'Client user submitting change',
    `title` VARCHAR(200) NOT NULL,
    `description` TEXT NOT NULL,
    `reason` TEXT DEFAULT NULL COMMENT 'Why the client needs the change',
    `attachment_file_id` INT UNSIGNED DEFAULT NULL COMMENT 'Optional reference file (project_files.id)',
    `estimated_cost` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `estimated_days` INT UNSIGNED NOT NULL DEFAULT 0,
    `explanation` TEXT DEFAULT NULL,
    `status` ENUM('pending', 'estimated', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    `reviewed_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'First opened by the project freelancer',
    `estimated_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'Latest estimate sent to the client',
    `decided_at` TIMESTAMP NULL DEFAULT NULL,
    `decided_by` INT UNSIGNED DEFAULT NULL COMMENT 'Client user who approved/rejected',
    `decision_comment` TEXT DEFAULT NULL,
    `budget_before` DECIMAL(12, 2) DEFAULT NULL COMMENT 'Project budget at approval time',
    `deadline_before` DATE DEFAULT NULL,
    `budget_after` DECIMAL(12, 2) DEFAULT NULL,
    `deadline_after` DATE DEFAULT NULL,
    `ai_draft` TEXT DEFAULT NULL COMMENT 'Latest AI estimate draft (JSON) — freelancer-only',
    `ai_drafted_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Submission time',
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_scope_requests_project_id` (`project_id`),
    INDEX `idx_scope_requests_requested_by` (`requested_by`),
    INDEX `idx_scope_requests_status` (`status`),
    INDEX `idx_scope_requests_created_at` (`created_at`),
    INDEX `idx_scope_requests_attachment` (`attachment_file_id`),
    INDEX `idx_scope_requests_decided_by` (`decided_by`),
    CONSTRAINT `fk_scope_requests_project` FOREIGN KEY (`project_id`)
        REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_scope_requests_user` FOREIGN KEY (`requested_by`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_scope_requests_attachment` FOREIGN KEY (`attachment_file_id`)
        REFERENCES `project_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_scope_requests_decided_by` FOREIGN KEY (`decided_by`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: scope_request_history
-- Description: Audit trail of changes and approvals for ScopeGuard requests
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `scope_request_history` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `scope_request_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL COMMENT 'User performing the action',
    `action` VARCHAR(50) NOT NULL COMMENT 'submitted, estimated, approved, rejected',
    `comment` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_scope_history_request_id` (`scope_request_id`),
    INDEX `idx_scope_history_user_id` (`user_id`),
    CONSTRAINT `fk_scope_history_request` FOREIGN KEY (`scope_request_id`)
        REFERENCES `scope_requests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_scope_history_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: invoices
-- Description: Billing records generated for projects and clients
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `invoices` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `project_id` INT UNSIGNED NOT NULL,
    `client_id` INT UNSIGNED NOT NULL,
    `invoice_number` VARCHAR(50) NOT NULL UNIQUE,
    `issue_date` DATE NOT NULL,
    `due_date` DATE NOT NULL,
    `subtotal` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `tax_rate` DECIMAL(5, 2) NOT NULL DEFAULT 0.00 COMMENT 'Tax percentage applied to subtotal',
    `tax` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `total_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `paid_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `status` ENUM('unpaid', 'partially_paid', 'paid', 'overdue') NOT NULL DEFAULT 'unpaid',
    `notes` TEXT DEFAULT NULL,
    `created_by` INT UNSIGNED DEFAULT NULL COMMENT 'Freelancer who issued the invoice',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_invoices_project_id` (`project_id`),
    INDEX `idx_invoices_client_id` (`client_id`),
    INDEX `idx_invoices_status` (`status`),
    INDEX `idx_invoices_due_date` (`due_date`),
    INDEX `idx_invoices_issue_date` (`issue_date`),
    INDEX `idx_invoices_created_by` (`created_by`),
    CONSTRAINT `fk_invoices_project` FOREIGN KEY (`project_id`)
        REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_invoices_client` FOREIGN KEY (`client_id`)
        REFERENCES `clients` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_invoices_created_by` FOREIGN KEY (`created_by`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: invoice_items
-- Description: Individual line items on an invoice
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `invoice_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `invoice_id` INT UNSIGNED NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `quantity` DECIMAL(8, 2) NOT NULL DEFAULT 1.00,
    `unit_price` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `total` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_invoice_items_invoice_id` (`invoice_id`),
    CONSTRAINT `fk_invoice_items_invoice` FOREIGN KEY (`invoice_id`)
        REFERENCES `invoices` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: payments
-- Description: Payment transactions recorded against invoices
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `invoice_id` INT UNSIGNED NOT NULL,
    `amount` DECIMAL(12, 2) NOT NULL,
    `payment_date` DATE NOT NULL,
    `payment_method` VARCHAR(50) NOT NULL DEFAULT 'Bank Transfer',
    `transaction_reference` VARCHAR(100) DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `recorded_by` INT UNSIGNED DEFAULT NULL COMMENT 'User who recorded the payment',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_payments_invoice_id` (`invoice_id`),
    INDEX `idx_payments_date` (`payment_date`),
    INDEX `idx_payments_recorded_by` (`recorded_by`),
    CONSTRAINT `fk_payments_invoice` FOREIGN KEY (`invoice_id`)
        REFERENCES `invoices` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_payments_recorded_by` FOREIGN KEY (`recorded_by`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: payment_updates
-- Description: Mobile-banking payments reported by the client (bKash / Nagad /
--              Rocket). Pending until the freelancer confirms (creates a payment)
--              or rejects (with a reason).
-- -----------------------------------------------------------------------------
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

-- -----------------------------------------------------------------------------
-- Table: project_files
-- Description: File metadata for assets and deliverables uploaded to projects
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `project_files` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `project_id` INT UNSIGNED NOT NULL,
    `uploaded_by` INT UNSIGNED NOT NULL,
    `original_filename` VARCHAR(255) NOT NULL,
    `stored_filename` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `file_size` INT UNSIGNED NOT NULL COMMENT 'File size in bytes',
    `file_type` VARCHAR(100) NOT NULL COMMENT 'MIME type',
    `category` VARCHAR(30) NOT NULL DEFAULT 'other' COMMENT 'documents, designs, images, requirements, reports, deliverables, other',
    `description` VARCHAR(500) DEFAULT NULL,
    `visibility` ENUM('private','shared') NOT NULL DEFAULT 'private' COMMENT 'shared = visible to the project client',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_project_files_project_id` (`project_id`),
    INDEX `idx_project_files_uploaded_by` (`uploaded_by`),
    INDEX `idx_project_files_category` (`category`),
    INDEX `idx_project_files_visibility` (`visibility`),
    INDEX `idx_project_files_created_at` (`created_at`),
    CONSTRAINT `fk_project_files_project` FOREIGN KEY (`project_id`)
        REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_project_files_user` FOREIGN KEY (`uploaded_by`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: activity_logs
-- Description: System-wide audit log for tracking significant user operations
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `action` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(50) DEFAULT NULL COMMENT 'project, task, invoice, scope_request',
    `entity_id` INT UNSIGNED DEFAULT NULL,
    `details` TEXT DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_activity_logs_user_id` (`user_id`),
    INDEX `idx_activity_logs_entity` (`entity_type`, `entity_id`),
    INDEX `idx_activity_logs_created_at` (`created_at`),
    CONSTRAINT `fk_activity_logs_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: form_templates
-- Description: Form templates created manually or via AI (MCP Form Generator)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `form_templates` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL COMMENT 'Owner / Freelancer',
    `title` VARCHAR(200) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `schema_json` LONGTEXT NOT NULL COMMENT 'JSON definition of fields and validation',
    `status` ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'draft',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_form_templates_user_id` (`user_id`),
    INDEX `idx_form_templates_status` (`status`),
    CONSTRAINT `fk_form_templates_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: form_submissions
-- Description: Responses submitted to form templates by clients/leads
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `form_submissions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `form_template_id` INT UNSIGNED NOT NULL,
    `client_id` INT UNSIGNED DEFAULT NULL,
    `response_json` LONGTEXT NOT NULL COMMENT 'JSON response data',
    `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_form_submissions_template_id` (`form_template_id`),
    INDEX `idx_form_submissions_client_id` (`client_id`),
    UNIQUE INDEX `uq_form_submissions_form_client` (`form_template_id`, `client_id`),
    CONSTRAINT `fk_form_submissions_template` FOREIGN KEY (`form_template_id`)
        REFERENCES `form_templates` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_form_submissions_client` FOREIGN KEY (`client_id`)
        REFERENCES `clients` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: notifications
-- Description: In-app notifications (e.g. ScopeGuard request / estimate / decision)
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

-- Re-enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;

