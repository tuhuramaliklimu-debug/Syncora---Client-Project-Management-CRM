# Syncora — Client & Project Management CRM

**Live Website:** https://syncora-client-project-management-crm-production.up.railway.app/

**Syncora** is a full-stack **PHP 8.1+ & MySQL** Client & Project Management CRM built with a custom lightweight MVC architecture (no monolithic framework). It unifies client onboarding, sales leads, project delivery, milestone roadmaps, task boards, formal change-request governance (**ScopeGuard**), invoicing & payments, file sharing, analytics reporting, and an **MCP (Model Context Protocol)** server for AI-assisted dynamic form generation.

---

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

## User Guide

### Getting started
1. Open the [live site](https://syncora-client-project-management-crm-production.up.railway.app/) and choose your portal: **Freelancer** or **Client**.
2. Register with email and password, or click **Continue with Google**.
3. After login you land on the **Dashboard**. Use the sidebar to move between modules (on mobile, tap the menu icon).

### For freelancers
1. **Add a client:** go to **Clients → New Client**, then fill in the name, email and company.
2. **Give the client a login:** open the client and click **Invite to Portal**. Send them the invite link. When they sign up through it, their account is linked to this client automatically.
3. **Track leads:** in **Leads**, add possible clients and drag them across the Kanban board as talks progress. Click **Convert to Client** when they say yes.
4. **Create a project:** in **Projects → New Project**, pick the client and set the budget, deadline and status.
5. **Plan the work:** add **Milestones** (big phases) and **Tasks** (small jobs). Tick tasks done; project progress updates by itself.
6. **Share files:** upload files to a project and choose whether each one is *internal* or *visible to the client*.
7. **Bill the client:** in **Invoices → New Invoice**, add line items and tax. Then:
   - Click **Send Reminder** to email the client.
   - Use **Record Payment** when you are paid in cash or by bank.
8. **Review client payment reports:** when a client reports a bKash, Nagad or Rocket payment, you get a notification and the invoice shows a banner. Check the TrxID in your wallet, then:
   - **Confirm**: it becomes a real payment and the balance goes down.
   - **Reject**: you must give a reason, and the client sees it.
9. **Handle extra work (ScopeGuard):** when a client sends a change request, open it and fill in the cost and time impact. Click **Draft with AI** for a suggestion, then **Use this draft** and edit it before sending. The client then approves or rejects it.
10. **Forms:** in **Forms**, build onboarding or feedback forms and share them with clients.
11. **Reports:** see revenue, project and productivity reports; print or export them.

### For clients
1. Sign up through the **invite link** your freelancer sent, so your account is linked to your projects.
2. **Follow your work:** see your projects, milestones, tasks and shared files. You can read them but not change them.
3. **Ask for extra work:** in **ScopeGuard → New Change Request**, describe what you need. When the freelancer sends the estimate, **Approve** or **Reject** it.
4. **Pay an invoice:** open the invoice, pay by bKash, Nagad or Rocket, then fill in **Report a Payment**:
   - Choose the method and enter the amount, date and **TrxID**. **Full amount** fills in what is left.
   - Optionally add the number you paid from, a receipt (image or PDF, up to 5 MB) and a note.
   - Your report stays **pending** until the freelancer confirms it. You can **Withdraw** it while it is pending.
5. **Forms:** fill in any forms your freelancer shares with you.
6. **Notifications:** the bell icon tells you about new invoices, confirmed or rejected payments, and estimates.

### For admins
- **Admin → Users:** see all users, change their role, or suspend an account. A suspended user is logged out at once.

### Your profile
- **Profile:** change your name, photo and password.
- **AI Assistant (MCP):** create a personal token so an AI assistant can draft forms for you (see [MCP Server](#mcp-server-mcpserverphp)). The token is shown once. After you copy it, it is hidden, so store it safely.

---

## Software Architecture

Syncora uses a **Layered Custom MVC + Front Controller** architecture built in PHP 8.1+ without external framework overhead. Every entry surface (web UI, JSON API, CLI jobs, and the MCP stdio server) shares the same domain models, validation helpers, and PDO database layer.

### High-Level System Architecture

```mermaid
flowchart TB
    subgraph Clients["Clients & Consumers"]
        Web["Web Browser (HTML/CSS/JS + Chart.js)"]
        ApiClient["REST / Fetch Client (/api/*)"]
        AiHost["AI Assistant (Claude / MCP Client)"]
        Cron["CLI / Cron Jobs (cli/*.php)"]
    end

    subgraph Entry["Entrypoints"]
        Front["public/index.php + routes/web.php"]
        McpSrv["mcp/server.php (stdio JSON-RPC)"]
        CliEntry["cli/make_admin.php & cli/send_reminders.php"]
    end

    subgraph App["Application & Service Layer"]
        Ctrls["17 Controllers (Auth, Role & CSRF Guards)"]
        Helpers["Helpers (Auth, GoogleAuth, FileUpload, FormSchema, AiEstimator, Money, Mailer, JsonResponder)"]
    end

    subgraph Data["Domain & Persistence Layer"]
        Models["13 PDO Models (Role-Scoped SQL Queries)"]
        DB[("MySQL / MariaDB (syncora)")]
        Storage["Local Storage (storage/uploads, storage/logs)"]
    end

    subgraph External["External Integrations"]
        Google["Google OAuth 2.0"]
        Anthropic["Anthropic Claude API"]
        Mail["SMTP / Mailer"]
    end

    Web --> Front
    ApiClient --> Front
    AiHost --> McpSrv
    Cron --> CliEntry

    Front --> Ctrls
    McpSrv --> Models
    CliEntry --> Models
    Ctrls --> Helpers
    Ctrls --> Models
    Models --> DB
    Helpers --> Storage
    Helpers --> Google
    Helpers --> Anthropic
    Helpers --> Mail
```

### Architectural Layers

| Layer | Responsibility | Key Files |
|---|---|---|
| **Front Controller & Routing** | Normalizes URI, loads `.env` & dependencies, starts session, dispatches static and `{id}` routes, returns JSON 404/405 for `/api/*` | `public/index.php`, `routes/web.php`, `public/.htaccess` |
| **Controllers** | Enforce authentication (`Auth::check()`), CSRF tokens (`Auth::csrfCheck()`), and role permissions; coordinate models and views/JSON | `app/controllers/*Controller.php` |
| **Helpers & Services** | Encapsulate cross-cutting concerns: session/CSRF (`Auth`), OAuth (`GoogleAuth`), uploads (`FileUpload`), schema validation (`FormSchema`), AI drafting (`AiEstimator`), currency (`Money`), email (`Mailer`), pagination (`PaginatedList`), JSON responses (`JsonResponder`) | `app/helpers/*.php` |
| **Models (Data Access)** | Execute PDO prepared statements with ownership/portal scoping (`user_id` for freelancers, `client_user_id` for clients/customers) | `app/models/*.php` |
| **Presentation** | Server-rendered PHP templates with shared layout partials (`sidebar.php`, `topbar.php`, `flash.php`) and modular CSS/JS | `app/views/*`, `public/assets/*` |
| **MCP & CLI** | Expose Syncora capabilities outside HTTP using the exact same models and `FormSchema` rules | `mcp/server.php`, `cli/*.php` |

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

## Deployment (how Syncora is deployed on Railway)

The live site runs on **[Railway](https://railway.app)** as two services in one project: the **web app** (built from this repo's `Dockerfile`) and a **MySQL** database.

### How the container is built (`Dockerfile`)
1. Starts from the official **`php:8.2-apache`** image.
2. Installs the PHP extensions `pdo_mysql`, `mysqli` and `zip`, and turns on Apache `mod_rewrite` for clean URLs.
3. Copies in **Composer** and runs `composer install --no-dev` (Guzzle and the Anthropic SDK).
4. Creates `storage/uploads` and `storage/logs` and lets Apache (`www-data`) write to them.
5. Points Apache's web root at **`public/`**, so only `public/index.php` and the assets can be reached from the web, and allows `.htaccess`.
6. Starts with **`docker-start.sh`**, which makes Apache listen on the **`PORT`** Railway gives the container (8080 if none is given).

`.dockerignore` keeps `.env`, `vendor/`, uploads, logs and the local Railway helper scripts out of the image.

### Steps I followed
1. **Pushed the code to GitHub** (`main` branch).
2. **Created a Railway project → Deploy from GitHub repo.** Railway found the `Dockerfile` and built the image.
3. **Added a MySQL database** to the same project (**+ New → Database → MySQL**).
4. **Set the environment variables** in the web service's **Variables** tab. The app reads them with `getenv()`, and they take priority over `.env`:

   | Variable | Value |
   |---|---|
   | `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | The MySQL service's connection details (its `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD`) |
   | `APP_URL` | The public Railway URL |
   | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | For "Continue with Google" |
   | `GEMINI_API_KEY` or `ANTHROPIC_API_KEY` | For ScopeGuard "Draft with AI" (optional) |
   | `BREVO_API_KEY`, `MAIL_FROM`, `MAIL_FROM_NAME` | For invite, reminder and notification emails (optional). Railway's Free and Hobby plans block SMTP, so email goes through Brevo's HTTPS API; `MAIL_FROM` must be a sender verified in Brevo |
   | `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION` | SMTP instead of Brevo, e.g. Gmail locally (optional) |

5. **Created the database tables.** I imported `database/syncora.sql`, then each file in `database/migrations/` in date order. I did this from my own computer through the MySQL service's **public TCP proxy** with a local helper script (kept out of Git and the Docker image because it holds the password).
6. **Generated a public domain** (**Settings → Networking → Generate Domain**) and set `APP_URL` to it.
7. **Set up Google login:** added `https://<railway-domain>/auth/google/callback` as an authorised redirect URI in Google Cloud Console.
8. **Auto-deploy:** every push to `main` makes Railway rebuild and redeploy the app. If a push is not picked up, use **Deploy Latest Commit** from the command palette (Ctrl+K).

### Updating the live site
- **Code changes:** push to `main`; Railway redeploys by itself.
- **Database changes:** run the new file from `database/migrations/` on the Railway database **before** pushing code that needs it. Otherwise the pages that use the new table fail until the migration runs.

### Notes
- Uploaded files are saved in `storage/uploads` inside the container. Attach a **Railway Volume** at `/var/www/html/storage/uploads` so uploads survive redeploys.
- Other hosts that run Docker or PHP + MySQL (Render, Fly.io, a VPS or cPanel with `public/` as the web root) work the same way.
