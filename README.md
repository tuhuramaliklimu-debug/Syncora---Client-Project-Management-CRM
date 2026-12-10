# Syncora — Client & Project Management CRM

**Syncora** is a full-stack **PHP 8.1+ & MySQL** Client & Project Management CRM built with a custom lightweight MVC architecture (no monolithic framework). It unifies client onboarding, sales leads, project delivery, milestone roadmaps, task boards, formal change-request governance (**ScopeGuard**), invoicing & payments, file sharing, analytics reporting, and an **MCP (Model Context Protocol)** server for AI-assisted dynamic form generation.

---

## Live Demo

View the live project here: [Syncora](syncora-client-project-management-crm-production.up.railway.app)


## Key Features & Modules

| Module | Description | Entrypoints |
|---|---|---|
| **Public Landing & Auth** | Role-based portal gateway (`User/Freelancer`, `Client`, `Customer`), email/password auth, Google OAuth 2.0, CSRF protection | `HomeController`, `AuthController`, `GoogleAuth` |
| **Dashboard & Analytics** | Role-scoped KPI cards, Chart.js project status & monthly revenue charts, recent pipeline & priority deliverables | `DashboardController`, `Dashboard` |
| **Clients & Invites** | Client directory, linked portal accounts, client invite onboarding, project & billing summaries | `ClientController`, `Client` |
| **Leads Pipeline** | Sales lead tracking with List & Kanban views, status transitions, and one-click conversion to Client | `LeadController`, `Lead` |
| **Projects & Updates** | Executive matrix, grid cards & table list views, progress tracking, deadline monitoring, and project updates | `ProjectController`, `Project` |
| **Milestones & Roadmap** | High-level project phases, timeline/roadmap & list views, overdue tracking, and status cycling | `MilestoneController`, `Milestone` |
| **Tasks** | Deliverable task tracking with List & Kanban board views, priority tags, and completion toggles | `TaskController`, `Task` |
| **ScopeGuard** | Formal change requests, cost/timeline impact estimates, optional AI-assisted estimation (`AiEstimator`), client approval/rejection comparison & audit trail (`scope_request_history`) | `ScopeGuardController`, `ScopeRequest` |
| **Invoices & Payments** | Line-item invoices, tax/subtotal math (`Money`), partial & full payment tracking, and payment reminders (`Mailer`) | `InvoiceController`, `Invoice` |
| **Project Files** | Secure file uploads (`FileUpload`), visibility controls (internal vs. client-visible), previews, and downloads | `FileController`, `ProjectFile` |
| **Dynamic Forms & MCP** | Onboarding/survey form builder (`FormSchema`, `FormTemplate`), client submissions, and `mcp/server.php` stdio JSON-RPC server | `FormController`, `mcp/server.php` |
| **Reports & Exports** | Financial, project, and productivity analytics with printable views and data exports | `ReportController`, `Report` |
| **Notifications & Admin** | In-app notifications (`NotificationController`), user profile settings (`ProfileController`), and admin user/role management (`AdminController`) | `NotificationController`, `AdminController` |
| **JSON API & CLI** | Session + CSRF-protected JSON endpoints (`/api/clients`, `/api/projects`, `/api/tasks`, `/api/scope-requests`) and CLI scripts (`cli/`) | `ApiController`, `cli/*.php` |

---

## Architecture

Syncora follows a **Front Controller + Custom MVC** pattern designed for clarity, zero framework overhead, and strict role-based data isolation.

### Request Lifecycle

```mermaid
flowchart LR
    Browser["Browser / API Client"] --> Rewrite[".htaccess -> public/index.php"]
    Rewrite --> Bootstrap["Load .env, Database, Models, Helpers, Controllers"]
    Bootstrap --> Session["Auth::start()"]
    Session --> Router["routes/web.php Dispatch (Method + URI / {id})"]
    Router --> Controller["Controller Action (Auth + CSRF + Role Guard)"]
    Controller --> Model["Model (PDO Prepared Statements + Role Scoping)"]
    Model --> MySQL[("MySQL (syncora)")]
    Controller --> View["PHP View (app/views/*) or JsonResponder"]
    View --> Browser
```

### Directory Structure

```text
Syncora/
├── app/
│   ├── config/
│   │   ├── Database.php         # PDO MySQL singleton (reads DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS)
│   │   ├── env.php              # Minimal .env loader (server env vars take precedence)
│   │   └── google.php           # Google OAuth 2.0 configuration
│   ├── controllers/             # 17 HTTP/API controllers (Auth, Dashboard, Clients, Leads, Projects,
│   │                            # Tasks, Milestones, ScopeGuard, Invoices, Files, Reports, Forms,
│   │                            # Notifications, Profile, Admin, Home, Api)
│   ├── helpers/                 # Shared utilities: Auth, GoogleAuth, FileUpload, FormSchema,
│   │                            # AiEstimator, JsonResponder, Mailer, Money, PaginatedList
│   ├── models/                  # 13 PDO data models with role-based query scoping
│   └── views/                   # Server-rendered PHP templates + shared layouts (sidebar, topbar, flash)
├── cli/
│   ├── make_admin.php           # Promote a user account to admin via CLI
│   └── send_reminders.php       # CLI job for sending invoice reminders
├── database/
│   ├── syncora.sql              # Base schema (17 tables)
│   ├── er-diagram.md            # Entity-relationship documentation
│   └── migrations/              # Incremental SQL migrations (ScopeGuard, Invoices, Files, AI Draft, Invites, MCP)
├── mcp/
│   └── server.php               # Standalone CLI stdio JSON-RPC MCP server (Dynamic Form Generator)
├── public/
│   ├── index.php                # Front controller & route dispatcher
│   ├── .htaccess                # Apache URL rewriting to index.php
│   └── assets/                  # Modular CSS & vanilla JS per feature module
├── routes/
│   └── web.php                  # Declarative [METHOD, URI, Controller, action] route table
├── storage/                     # Uploaded project & scope-request files (protected by .htaccess)
├── composer.json                # PHP >= 8.1, anthropic-ai/sdk, guzzlehttp/guzzle
└── AI_LOG.md                    # Phase-by-phase development changelog
```

---

## Role-Based Access Control (RBAC)

Syncora enforces permissions at both the **controller** and **SQL query** layers across 4 roles (`users.role`):

- **`admin`**: Full system access, including `/admin/users` user status and role management.
- **`freelancer`**: Manages their own clients, leads, projects, milestones, tasks, invoices, files, forms, and ScopeGuard estimates (`p.user_id = :uid`).
- **`client` / `customer`**: Read-only access to assigned projects, milestones, tasks, and client-visible files; can submit and approve/reject ScopeGuard change requests, submit forms, and view invoices (`p.client_id IN (SELECT id FROM clients WHERE client_user_id = :uid)`).

---

## Database Schema

Defined in `database/syncora.sql` (and extended by `database/migrations/*.sql`):

- **Core & Auth:** `users`, `clients`, `customers`, `notifications`, `activity_logs`
- **Pipeline & Delivery:** `leads`, `projects`, `milestones`, `tasks`, `project_files`
- **ScopeGuard:** `scope_requests`, `scope_request_history`
- **Billing:** `invoices`, `invoice_items`, `payments`
- **Forms & MCP:** `form_templates`, `form_submissions`

See `database/er-diagram.md` for entity relationships.

---

## Local Setup (XAMPP / PHP 8.1+)

1. **Install dependencies** (if `vendor/` is not present):
   ```bash
   composer install
   ```
2. **Create and migrate the database:**
   - Start **Apache** and **MySQL** in XAMPP.
   - Create a database named `syncora` and import `database/syncora.sql`.
   - Apply the SQL files in `database/migrations/` in chronological order (`2026_12_02_scope_guard_upgrade.sql` through `2026_12_09_mcp_forms.sql`).
3. **Configure environment variables (`.env` in project root):**
   ```env
   DB_HOST=localhost
   DB_PORT=4306
   DB_NAME=syncora
   DB_USER=root
   DB_PASS=
   ```
   *(Server/OS environment variables automatically override `.env` values via `app/config/env.php`.)*
4. **Open in browser:**
   `http://localhost/Syncora/public/`

---

## MCP Server (`mcp/server.php`)

Syncora includes a stdio JSON-RPC MCP server (`PHP_SAPI === 'cli'`) that lets an AI assistant draft onboarding/survey forms directly into `form_templates` as drafts:

- **Command:** `C:\xampp\php\php.exe`
- **Args:** `C:\xampp\htdocs\Syncora\mcp\server.php`
- **Env:** `SYNCORA_MCP_TOKEN=<personal token from Profile -> AI Assistant (MCP)>`

Tokens are stored as SHA-256 hashes (`users.mcp_token_hash`), and every tool call validates the user's active role and schema rules (`FormSchema`, `FormTemplate`).

---

## Deployment Notes

Because Syncora is a stateful **PHP + MySQL** app with local file uploads (`storage/`):
- **Recommended hosts:** Railway, Render (PHP/Apache Docker), Fly.io, or cPanel/VPS PHP hosting with MySQL 8 / MariaDB and `public/` set as the web root.
- **Note on Vercel:** Vercel does not execute PHP natively without a custom serverless PHP runtime and cloud MySQL database, and serverless filesystems do not persist `storage/` uploads or file-based PHP sessions.
