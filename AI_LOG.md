phase 1 : Authentication

### Auth Forms Created (2026-11-07)
- `public/assets/css/auth.css` — Shared auth page styles (Syncora design palette).
- `app/views/auth/signup.php` — Signup form view (name, email, password, confirm, CSRF).
- `app/views/auth/login.php` — Login form view (email, password, CSRF).
- `app/controllers/AuthController.php` — Signup and login controller logic.
- `app/models/User.php` — User model (findByEmail, create with password_hash).
- `app/helpers/Auth.php` — Session management, CSRF tokens, redirects.
- `app/config/Database.php` — PDO singleton connection.
- `public/index.php` — Front controller routing.
- `public/.htaccess` and `.htaccess` — URL rewriting.


### Database Setup
- Created `syncora` database schema in `database/syncora.sql`.
- Defined tables for `users`, `clients`, `customers`, `projects`, and `tasks`, along with extended CRM tables (`leads`, `milestones`, `scope_requests`, `scope_request_history`, `invoices`, `invoice_items`, `payments`, `project_files`, `activity_logs`, `form_templates`, `form_submissions`).
- Documented entity relationships in `database/er-diagram.md`.

---

## Phase 2: Dashboard & Analytics (2026-11-07)

### Created Components
- `app/models/Dashboard.php`:
  - Implemented OOP data access layer for real-time dashboard analytics.
  - Role-specific metric queries (`getFreelancerStats()`, `getAdminStats()`, `getClientStats()`).
  - PDO prepared statement aggregations for clients, active/completed projects, pending/overdue tasks, invoiced revenue, outstanding balances, and ScopeGuard change requests.
  - Project status distribution grouping for Chart.js doughnut visualization.
  - Past 6-month monthly payment calculations for Chart.js bar chart.
  - Safe zero-state handling and `seedDemoData()` helper for testing and demonstration.
- `app/controllers/DashboardController.php`:
  - Session verification (`Auth::check()`, redirect to `/login` for unauthenticated access).
  - Role-based data binding and view coordination.
  - Route action for optional one-click demo data population (`/dashboard/seed-demo`).
- `app/views/layouts/sidebar.php`:
  - Modern, responsive desktop & mobile navigation sidebar matching Syncora design specifications.
  - Syncora branding, navigation links (Dashboard, Clients, Leads, Projects, Tasks, Milestones, ScopeGuard, Invoices, Files, Reports), and user snippet with quick logout.
- `app/views/layouts/topbar.php`:
  - Sticky top header with mobile sidebar toggle, search bar, role pill indicator, and primary action shortcuts.
- `app/views/dashboard/index.php`:
  - Responsive pastel metric cards with distinct accent colors:
    - Total Clients (`#FFF2B2` Soft Yellow)
    - Active Projects (`#ABC6E7` Soft Blue)
    - Pending Tasks (`#FFE0BA` Peach)
    - Total Revenue (`#FFF7D6` Cream)
    - Outstanding Invoices (`#FFF2B2` Soft Yellow)
    - ScopeGuard Pending Requests (`#EAF8F1` Green)
  - Interactive Chart.js visualizations (Donut chart for Project Statuses, Bar chart for Monthly Revenue).
  - Recent Projects pipeline table with progress tracks and status badges.
  - Priority deliverables list with due dates and urgency tags.
- `public/assets/css/dashboard.css`:
  - Complete design token stylesheet following `DESIGN.md` (Inter font, soft pastel accents, rounded 16px cards, subtle drop shadows, responsive breakpoints).
- `public/index.php`:
  - Added routing for `/` and `/dashboard` pointing to `DashboardController::index()`, and `/dashboard/seed-demo`.
- `app/helpers/Auth.php`:
  - Extended helper with `Auth::id()` and `Auth::name()` getters.
  - Ensured `Auth::start()` is invoked within `csrfCheck()` and initialized globally at `public/index.php` to prevent premature session loss during POST authentication requests.

---

## Phase 3: Google OAuth 2.0 Authentication (2026-11-13)

### Created & Updated Components
- `app/config/google.php`:
  - Configuration file for Google OAuth credentials (`client_id` and `client_secret` with environment variable support).
- `app/helpers/GoogleAuth.php`:
  - OAuth 2.0 client implementation.
  - Generates secure authorization URLs with CSRF `state` tokens.
  - Verifies state on callback to prevent CSRF attacks.
  - Exchanges authorization codes for access tokens via Google OAuth token endpoint.
  - Fetches authenticated user profile info (`sub`, `email`, `name`, `picture`).
- `app/models/User.php`:
  - Added `findByGoogleId()`, `createWithGoogle()`, and `linkGoogleAccount()`.
  - Automatic account linking: if a user with the same email already exists, their Google ID is linked seamlessly.
- `app/controllers/AuthController.php`:
  - Added `googleRedirect()` and `googleCallback()` actions with error handling.
- `public/index.php`:
  - Registered `/auth/google` and `/auth/google/callback` routes.
- `database/syncora.sql` & database migration:
  - Added `google_id VARCHAR(100) DEFAULT NULL` column and index to `users` table.
  - Made `password` column nullable to support pure OAuth users.
- `app/views/auth/login.php` & `app/views/auth/signup.php`:
  - Added "Continue with Google" / "Sign up with Google" buttons with Google branding SVG.
- `public/assets/css/auth.css`:
  - Added styling for social divider and Google OAuth button matching Syncora design palette.

---

## Maintenance & Database Recovery (2026-11-14)

### MySQL Connection Refused (Error 2002) Resolution
- **Root Cause**: 
  - MySQL in XAMPP had stopped due to corrupted replication master info files (`multi-master.info` and `master.info`) in `C:\xampp\mysql\data\`, causing MariaDB to abort on startup with error `1593: Invalid (empty) username`.
  - The target port (`4306`) had no active listener, producing `SQLSTATE[HY000] [2002] No connection could be made because the target machine actively refused it`.
- **Fix Applied**:
  - Cleared corrupted replication tracking files (`multi-master.info`, `master.info`, `relay-log.info`, `mysql-relay-bin.*`).
  - Removed stale `mysql.pid` lock file.
  - Restarted MariaDB server process on port `4306`.
  - Updated `app/config/Database.php` with safe environment variable fallbacks and a user-friendly error fallback screen to prevent sensitive stack trace exposures.

---

## Phase 4: Role Identity Selection (User / Client / Customer) (2026-11-14)

### Created & Updated Components
- `database/syncora.sql` & database migration:
  - Updated `users.role` ENUM column to `ENUM('admin', 'freelancer', 'client', 'customer')`.
- `app/views/auth/login.php` & `app/views/auth/signup.php`:
  - Added an interactive 3-way Role Selector above the authentication forms (🧑‍💻 **User**, 🏢 **Client**, 👤 **Customer**).
  - Dynamically updates the form titles, role inputs, subtitles, and Google OAuth parameters based on the selected identity.
- `app/views/auth/select-role.php`:
  - Dedicated role selection portal gateway (`/portal` or `/select-role`) with descriptive identity cards for Users (Freelancers), Clients, and Customers.
- `app/controllers/AuthController.php`:
  - Enhanced `signupForm()`, `signup()`, `loginForm()`, and `login()` with role sanitization and verification.
  - Verifies that users log into the matching role portal, displaying a clear notice if the account is registered under a different role.
  - Propagates selected role through `googleRedirect()` and `googleCallback()`.
- `app/models/User.php`:
  - Validates role assignments during registration (`freelancer`, `client`, `customer`).
- `app/models/Dashboard.php` & `app/controllers/DashboardController.php`:
  - Supported customer role metrics alongside client and freelancer dashboards.
- `public/assets/css/auth.css`:
  - Styled segmented `.role-selector` and `.role-tab` buttons matching Syncora design palette with distinct color indicators.
  - Refined role selector into a modern, minimalist segmented pill control (`.role-toggle-group` and `.role-btn`) with clean monochrome vector SVG icons, smooth transitions, and crisp shadows.
- `public/index.php`:
  - Added routing for `/portal` and `/select-role`.

---

## Phase 5: Clients Module (2026-11-22)

### Created & Updated Components
- `app/models/Client.php`:
  - Data access model for clients with ownership verification and role-based scoping (freelancer vs admin).
  - Aggregate statistics (`getStats()`: total, active, inactive, archived counts).
  - Filtered listing (`getAll()`: search by name, company, email, phone; filter by status; calculates related project counts, total invoiced, and total paid).
  - Single record lookup (`findById()`: includes optional linked portal user info).
  - CRUD operations (`create()`, `update()`, `delete()`) with PDO prepared statements.
  - Relational queries (`getProjects()`, `getInvoices()`, `getClientStats()`, `getAvailablePortalUsers()`).
- `app/controllers/ClientController.php`:
  - Access control: verifies session and blocks unpermitted portal accounts from managing the directory.
  - `index()`: search, status filter tabs, metric cards, and responsive client records table.
  - `create()` & `store()`: validation, CSRF verification, portal user linking, and redirect with flash feedback.
  - `view()`: comprehensive client profile view with metrics (projects, billed, paid, balance), contact card, portal credentials status, private notes, associated projects pipeline, and billing invoices.
  - `edit()` & `update()`: pre-populated form, input validation, CSRF protection, and updates.
  - `delete()`: CSRF-guarded permanent deletion with cascade safety warnings.
- `app/helpers/Auth.php`:
  - Added flash message helpers: `setFlash()`, `getFlash()`, `hasFlash()`.
- `public/assets/css/clients.css`:
  - Soft pastel design implementation (`DESIGN.md` tokens):
  - Pastel avatar initials with color cycling (`avatar-pastel-1` through `5`).
  - Status pill badges (Active, Inactive, Archived).
  - Search input box with clear button and status filter tabs with count badges.
  - Clean client profile layout (hero card, 2-column detail grid, contact cards, projects & invoices tables).
  - Responsive layout for desktop, tablet, and mobile.
- `app/views/clients/index.php`:
  - Client directory list with stat cards, filter tabs, search toolbar, avatar table, and empty states.
- `app/views/clients/create.php`:
  - New client registration form with section headings, validation feedback, and optional portal user linking.
- `app/views/clients/edit.php`:
  - Client update form pre-populated with existing record data.
- `app/views/clients/view.php`:
  - Detailed client profile dashboard displaying contact info, portal status, internal notes, associated projects, and invoices.
- `routes/web.php` & `public/index.php`:
  - Registered `/clients`, `/clients/create`, `/clients/view`, `/clients/view/{id}`, `/clients/edit`, `/clients/edit/{id}`, and `/clients/delete`.
  - Upgraded front controller dispatcher in `public/index.php` to handle dynamic route regex parameters.

---

## Maintenance: Demo Data & Demo Seeder Removal (2026-11-22)
- **Database Cleared**:
  - Truncated all demo records from `clients`, `projects`, `tasks`, `invoices`, `scope_requests`, `customers`, and related tracking tables while preserving registered user accounts.
  - Reset table auto-increment sequences.
- **Code Cleaned**:
  - Removed "Load Demo Data" button from `app/views/dashboard/index.php` and replaced with quick action buttons (`+ New Client`, `+ New Project`).
  - Removed `seedDemoData()` method from `app/models/Dashboard.php`.
  - Removed `seedDemo()` action from `app/controllers/DashboardController.php`.
  - Removed `/dashboard/seed-demo` route from `routes/web.php`.

---

## Phase 6: Tasks Module (2026-11-23)

### Created & Updated Components
- `database/syncora.sql` & database schema:
  - Modified `tasks.project_id` to be nullable (`DEFAULT NULL`) allowing flexible standalone deliverables and general tasks alongside project deliverables.
- `app/models/Task.php`:
  - Data access model with role scoping (freelancer, client, customer, admin).
  - Aggregate statistics (`getStats()`: total, to_do, in_progress, completed, and overdue counts).
  - Filtered listing (`getAll()`: search by title/description/project; filter by status, priority, and project).
  - Single record lookup (`findById()`: includes relational parent project, client, and assignee details).
  - CRUD operations (`create()`, `update()`, `delete()`, `toggleStatus()`).
  - Real-time project progress synchronization (`updateProjectProgress()`: automatically updates `projects.progress` upon task completion or status change).
  - Relational helpers: `getUserProjects()`, `getAssignableUsers()`.
- `app/controllers/TaskController.php`:
  - `index()`: supports filtering, searching, and dual view modes (List view & 3-column Kanban Board view).
  - `create()` & `store()`: validation, CSRF checks, optional project pre-selection.
  - `view()`: full task inspection with properties, timestamps, parent project, and assignee.
  - `edit()` & `update()`: pre-populated editing form.
  - `toggle()`: 1-click status cycle / advance supporting both form posts and AJAX responses.
  - `delete()`: safe deletion with CSRF verification and automatic project progress recalculation.
- `public/assets/css/tasks.css`:
  - Soft pastel design implementation (`DESIGN.md` tokens):
  - View switcher (List vs Kanban Board).
  - Interactive checkboxes with smooth checkmark animations.
  - Priority chips (High, Medium, Low) and status pills (To Do, In Progress, Completed).
  - Overdue warning badges with date formatters.
  - 3-column Kanban layout with responsive cards and quick status movement buttons.
- `app/views/tasks/index.php`:
  - Tasks directory with metric stat cards, filter toolbar, search bar, list view, and Kanban board view.
- `app/views/tasks/_card.php`:
  - Reusable Kanban card component with quick status advancement buttons.
- `app/views/tasks/create.php`:
  - Task creation form with project selector, assignee selector, priority, status, and due date.
- `app/views/tasks/edit.php`:
  - Pre-populated task editing form.
- `app/views/tasks/view.php`:
  - Task overview hero with 1-click status toggle, properties grid, and acceptance criteria / description.
- `routes/web.php` & `public/index.php`:
  - Registered `/tasks`, `/tasks/create`, `/tasks/view`, `/tasks/view/{id}`, `/tasks/edit`, `/tasks/edit/{id}`, `/tasks/toggle`, and `/tasks/delete`.

---

## Phase 7: Leads & Sales Pipeline Module (2026-11-24)

### Created & Updated Components
- `app/models/Lead.php`:
  - Data access model for prospective clients and sales pipeline management.
  - Role-scoped queries using `:u1` to prevent duplicate PDO named parameters.
  - Metrics tracking (`getStats()`: total leads, active in pipeline, won/converted count, won revenue, total value, pipeline value, win/conversion rate).
  - Filtered listing (`getAll()`: search across name, company, email, phone, and source; filter by pipeline stage or acquisition source; configurable sorting).
  - Single record lookup (`findById()`: includes owner details and converted client information).
  - CRUD operations (`create()`, `update()`, `delete()`, `updateStatus()`).
  - One-click Conversion (`convertToClient()`: transactional conversion creating a new client in `clients` or linking to an existing client, updating lead status to `converted`, and syncing notes).
  - Helpers: `getSources()` for dynamic source options, `getUserClients()` for conversion linking.
- `app/controllers/LeadController.php`:
  - Access control: blocks client portal users (leads are strictly for freelancers and administrators).
  - `index()`: dual view modes (Table List view & 6-stage Sales Pipeline Kanban Board view), stage metrics, and source filtering.
  - `create()` & `store()`: opportunity creation with validation, custom source support, and CSRF protection.
  - `view()`: full deal profile, interactive stage stepper, deal metrics, contact info, notes, and conversion modal.
  - `edit()` & `update()`: pre-populated editing form for deal value, stages, and contact info.
  - `status()`: fast pipeline stage updater with AJAX JSON support for Kanban drag-and-drop.
  - `convert()`: converts lead into an active Client account with transaction safety.
  - `delete()`: safe deletion with CSRF token verification.
- `public/assets/css/leads.css`:
  - Soft pastel palette styling adhering to `DESIGN.md`.
  - 6-stage color tokens: New (Blue), Contacted (Teal), In Discussion (Amber), Proposal Sent (Violet), Converted (Emerald), Rejected (Slate).
  - Pipeline Kanban layout with stage column headers, deal counts, and sum of values.
  - Interactive drag-and-drop and hover animations for lead cards.
  - Visual stage progression stepper on profile page with active and completed milestones.
  - "Converted to Client" banner with one-click direct access to the client account.
  - Clean conversion modal styling.
- `app/views/leads/index.php`:
  - Leads directory with top metrics (Total Leads, Pipeline Value, Won Revenue, Win Rate), toolbar with status tabs and source filter, Table list view, and Pipeline Kanban board view.
- `app/views/leads/_card.php`:
  - Reusable Kanban deal card partial with value chip, source pill, contact shortcuts, and quick stage switcher.
- `app/views/leads/create.php`:
  - Lead registration form with contact details, company, estimated value, source, stage, and notes.
- `app/views/leads/edit.php`:
  - Full opportunity edit form pre-populated with existing record data.
  - Custom source specification toggle.
- `app/views/leads/view.php`:
  - Complete lead overview dashboard with hero card, visual stage progression stepper, deal & contact grids, notes, and convert modal.
- `routes/web.php` & `public/index.php`:
  - Registered `/leads`, `/leads/create` (GET+POST), `/leads/view`, `/leads/view/{id}`, `/leads/edit`, `/leads/edit/{id}`, `/leads/edit` (POST), `/leads/status` (POST), `/leads/convert` (POST), and `/leads/delete` (POST).
  - Wired `Lead.php` model and `LeadController.php` in front controller bootstrap.

---

## Phase 8: Projects Module (2026-11-24)

### Created & Updated Components
- `app/models/Project.php`:
  - Data access model for project lifecycle and deliverables coordination.
  - Role scoping: admin has system-wide access; freelancer scoped to owned projects; client/customer scoped to their organization (`client_user_id`).
  - PDO duplicate named parameter protection (`:u1`, `:s1`..`:s4`).
  - Aggregate statistics (`getStats()`: total projects, planning, in_progress, review, completed, overdue, total budget, active budget, avg progress).
  - Filtered listing (`getAll()`: search across project title, description, client name, and company; filter by status and client; configurable sorting).
  - Single record lookup (`findById()`: includes client info, customer contact, and subquery task/invoice stats).
  - CRUD operations (`create()`, `update()`, `delete()`, `updateStatus()`).
  - Progress synchronizer (`recalculateProgress()`: computes completed tasks vs total tasks percentage and updates `projects.progress`).
  - Relational helpers: `getProjectTasks()`, `getProjectMilestones()`, `getProjectInvoices()`, `getUserClients()`, `getClientCustomers()`.
- `app/controllers/ProjectController.php`:
  - Authorization: enforces write protection (read-only access for client portal roles).
  - `index()`: dual views (Grid cards and Table list), status tabs, client filter, and search.
  - `create()` & `store()`: validation, CSRF checks, client assignment, pre-selection via `?client_id=...`.
  - `view()`: project dashboard with hero card, live progress bar, overview metrics, integrated deliverables task list with 1-click completion toggle, and client/scope details.
  - `edit()` & `update()`: pre-populated editing form for project parameters.
  - `status()`: fast status transitions (planning, in_progress, review, completed).
  - `recalculate()`: manually recalculate progress percentage from task deliverables.
  - `delete()`: safe deletion with CSRF verification.
- `public/assets/css/projects.css`:
  - Soft pastel palette adhering to `DESIGN.md`.
  - Status badges for planning (Slate), in_progress (Blue), review (Amber), and completed (Green).
  - Progress bar tracks and fills (`progress-fill-complete`, `progress-fill-review`).
  - Responsive project cards grid with hover elevations, client subtitle links, budget & task stats, and deadline chips (overdue / due soon indicators).
  - Project dashboard hero card and metrics row.
- `app/views/projects/index.php`:
  - Projects directory with top stats cards, view mode switcher (Grid vs List), filter toolbar, Grid cards view, and Table list view.
- `app/views/projects/create.php`:
  - Project registration form with client dropdown, budget, dates, status, initial progress, and scope objectives.
- `app/views/projects/edit.php`:
  - Pre-populated project editing form.
- `app/views/projects/view.php`:
  - Comprehensive project dashboard featuring hero summary, interactive progress bar, deliverables table with inline completion checkboxes, and scope details.
- `app/models/Client.php` & `app/models/Task.php`:
  - Added null coalescing (`??`) to optional keys in `create()` methods to prevent PHP undefined array key warnings.
- `routes/web.php` & `public/index.php`:
  - Registered `/projects`, `/projects/create` (GET+POST), `/projects/view`, `/projects/view/{id}`, `/projects/edit`, `/projects/edit/{id}`, `/projects/edit` (POST), `/projects/status` (POST), `/projects/recalculate` (POST), and `/projects/delete` (POST).
  - Wired `Project.php` model and `ProjectController.php` in front controller bootstrap.

---

## Phase 9: Milestones & Project Roadmap Module (2026-11-28)

### Created & Updated Components
- `app/models/Milestone.php`:
  - Data access model for project milestone and delivery phase tracking.
  - Role scoping: admin has system-wide access; freelancer scoped to owned project milestones (`p.user_id = :u1`); client/customer scoped to organization (`client_user_id`).
  - PDO duplicate named parameter protection (`:u1`, `:s1`..`:s4`).
  - Aggregate statistics (`getStats()`: total milestones, pending, in_progress, completed, overdue, due_soon, completion_rate).
  - Filtered listing (`getAll()`: search across title, description, project title, and client; filter by status and project; configurable sorting).
  - Single record lookup (`findById()`: includes project progress, budget, deadline, client details, and owner info).
  - Lifecycle management (`create()`, `update()`, `toggleStatus()`, `delete()`).
  - Status cycle (`toggleStatus()`: pending &rarr; in_progress &rarr; completed &rarr; pending with automated `completed_at` timestamp management).
  - Relational helper: `getUserProjects()`.
- `app/controllers/MilestoneController.php`:
  - Authorization: write operations (`create`, `store`, `edit`, `update`, `toggle`, `delete`) restricted to freelancers and administrators; client portal users have structured read-only access.
  - `index()`: dual view modes (**Roadmap Timeline View** grouped by parent project and **Table List View**), status tabs with counts, project selector dropdown, and search.
  - `create()` & `store()`: validation, CSRF verification, pre-selection via `?project_id=...`.
  - `view()`: full milestone inspection with hero card, countdown chips, deliverable criteria, and parent project card.
  - `edit()` & `update()`: pre-populated editing form for milestone parameters.
  - `toggle()`: 1-click status cycle supporting form POST and AJAX JSON responses.
  - `delete()`: safe deletion with CSRF token verification.
- `public/assets/css/milestones.css`:
  - Soft pastel palette adhering to `DESIGN.md`.
  - Status badges for pending (Slate), in_progress (Blue), completed (Green), and overdue (Red).
  - Vertical visual timeline track with milestone nodes, active states, progress checkmarks, and hover elevations.
  - Grouped project roadmap cards with embedded progress bars.
  - 1-click circular toggle checkboxes with completion animations.
- `app/views/milestones/index.php`:
  - Milestones directory with 4 top metrics cards, view mode switcher (Roadmap vs Table List), filter toolbar, Roadmap Timeline view, and Table List view.
- `app/views/milestones/create.php`:
  - Milestone registration form with parent project selector, target date, status, and deliverable criteria.
- `app/views/milestones/edit.php`:
  - Pre-populated milestone update form.
- `app/views/milestones/view.php`:
  - Comprehensive milestone dashboard featuring hero summary, target date countdown, 1-click status cycle button, deliverable acceptance criteria, and parent project card.
- `routes/web.php` & `public/index.php`:
  - Registered `/milestones`, `/milestones/create` (GET+POST), `/milestones/view`, `/milestones/view/{id}`, `/milestones/edit`, `/milestones/edit/{id}`, `/milestones/edit` (POST), `/milestones/toggle` (POST), and `/milestones/delete` (POST).
  - Wired `Milestone.php` model and `MilestoneController.php` in front controller bootstrap.




---

## Phase 10: ScopeGuard Change Request Module (2026-12-01)

### Workflow
1. Client submits a change request (title + description) on one of their active projects.
2. Freelancer reviews the request.
3. Freelancer sends an estimate: additional cost (৳), additional days, explanation. Can be revised until the client decides.
4. Client approves or rejects the estimate (only the client linked to the project; freelancers/admins cannot decide on their behalf).
5. On approval the project budget and deadline are updated in the same MySQL transaction as the status change and history entry. Rejection leaves the project untouched.

### Created & Updated Components
- `app/models/ScopeRequest.php`: role-scoped queries (admin / freelancer `p.user_id` / client `client_user_id`), stats, paginated filtered listing (10 per page), history, and workflow methods `create`, `updateRequest`, `saveEstimate`, `approve`, `reject`, `withdraw`. Status guards are enforced in SQL `WHERE` clauses; approve/reject lock the request and project with `SELECT ... FOR UPDATE`. `projectedChanges()` is shared by the approval preview and the actual update.
- `app/controllers/ScopeGuardController.php`: client-only (`create`, `store`, `edit`, `update`, `approve`, `reject`, `delete`) and freelancer/admin-only (`estimate`) guards, CSRF on every POST, input validation.
- `app/views/scope_guard/`: `index.php` (stats, status tabs, project filter, search, pagination), `view.php` (request, estimate form/result, approve/reject panel with before→after budget & deadline, decision history timeline), `create.php`, `edit.php`, plus partials `_head.php`, `_flash.php`, `_form.php`.
- `public/assets/css/scope_guard.css`: badges, table, pagination, estimate/decision panels, history timeline.
- `routes/web.php` & `public/index.php`: registered `/scope-guard` routes and wired the model/controller.

---

## Phase 11: ScopeGuard Upgrade — Attachments, Review Page, Notifications (2026-12-02)

### Database (`database/migrations/2026_12_02_scope_guard_upgrade.sql`, also folded into `syncora.sql`)
- `scope_requests` += `reason`, `attachment_file_id` (FK `project_files`, reused for attachments), `reviewed_at`, `estimated_at`, `decided_at`, `decided_by` (FK `users`), `decision_comment`, and an approval snapshot `budget_before/after`, `deadline_before/after`; indexes on `created_at`, `attachment_file_id`, `decided_by`. `created_at` is the submission time.
- New `notifications` table (Syncora had no notification system).
- Additive and idempotent (`IF NOT EXISTS`); no data is dropped.

### Workflow & security
- Submit (client, own open project, optional attachment) → first open by the project freelancer logs `reviewed` → estimate sent / updated (freelancer or admin; cost ≥ 0, whole days 0–3650, at least one > 0, explanation required) → client approves or rejects on a dedicated review page → approval updates project budget + deadline, request status, snapshot, history and notification in one transaction under `SELECT … FOR UPDATE`; repeated approvals return 409 and change nothing.
- Ownership and status are re-checked in SQL for every action; freelancers/admins cannot decide; clients cannot change estimates.
- Attachments: extension + finfo MIME allow-list, 5 MB limit, random filenames, stored in `storage/uploads/` (denied by `storage/.htaccess`), downloaded only via `/scope-guard/attachment` after an access check.
- Notifications on submit, estimate (sent/updated), approve and reject; topbar bell with unread count.

### Frontend
- Dashboard: stat cards, status tabs, search (request title, project, client name/company), project filter, newest/oldest sort, pagination, mobile card layout.
- `public/assets/js/scope_guard.js`: Fetch submission with spinners, confirmation dialog, inline errors, live estimate impact preview.

### Testing
- End-to-end HTTP suite against a separate `syncora_test` database: 131 checks covering all 8 required scenarios plus validation, uploads, CSRF, withdraw/edit, filters, notifications and warning-free rendering — all passing.

---

## Phase 12: Invoices & Payments Module (2026-12-03)

### Database (`database/migrations/2026_12_03_invoices_upgrade.sql`, also folded into `syncora.sql`)
- Reuses existing `invoices`, `invoice_items`, `payments`.
- `invoices` += `tax_rate` (backfilled from tax/subtotal for older rows), `created_by` (FK users); index on `issue_date`.
- `payments` += `recorded_by` (FK users). Additive and idempotent.

### Behaviour
- Freelancers create invoices on their own projects (client taken from the project), with line items, tax %, notes, issue/due dates; numbers are `INV-YYYY-NNNN` per issue year, generated under a range lock.
- Totals calculated in integer cents (`app/helpers/Money.php`); the server recalculates everything on save.
- Payments: full or partial, never above the outstanding balance (checked under `SELECT … FOR UPDATE`); invoice becomes Paid when fully received; payments can be removed (balance recalculated). Invoices with payments cannot be deleted; edits cannot reduce the total below the amount paid.
- Status derived from amounts and due date (Unpaid / Partially Paid / Paid / Overdue) and re-synced on page load so the dashboard and client pages agree.
- Clients see their own invoices read-only; admins read-only (PRD §4). Clients are notified when an invoice is issued and when a payment is recorded.
- UI: stats, status tabs, search (number/project/client), client & project filters, sort, pagination, live line-item editor, printable invoice (Print / Save as PDF), payment history, mobile card layouts.

### Shared refactors
- `app/helpers/JsonResponder.php` (Fetch-or-redirect responses) used by ScopeGuard and Invoices.
- `public/assets/js/forms.js` (Fetch submit, confirm dialog, spinners) and shared styles in `dashboard.css`; `app/views/layouts/flash.php`.
- `Money` helper with `CURRENCY_SYMBOL` env setting (default ৳) used by both modules.

### Testing
- New end-to-end suite: 106 checks (validation, totals, numbering, access control per role, partial/full payments, over-payment, removal, edit/delete rules, overdue logic, filters, integration with client profile and dashboard) — all passing.
- ScopeGuard regression suite re-run after the refactor: 131/131 passing.

---

## Phase 13: Project Files Module (2026-12-04)

### Database (`database/migrations/2026_12_04_files_module.sql`, also folded into `syncora.sql`)
- Reuses `project_files`: += `category`, `description`, `visibility` (private/shared), `updated_at`; indexes on category, visibility, created_at. Additive and idempotent.
- Existing ScopeGuard attachments backfilled to category Requirements, visibility Shared (the client uploaded them).
- File events go to the existing, previously unused `activity_logs` table (`entity_type = 'project_file'`).

### Behaviour
- Upload one or up to 10 files per request (10 MB each, `FILES_MAX_MB` in .env); all-or-nothing — one bad file rejects the batch and leaves no bytes behind.
- Extension + finfo MIME checks via the shared `FileUpload` helper (+ ppt, pptx, zip); random names under `storage/uploads/projects/<id>/` (blocked by `storage/.htaccess`).
- Access in SQL: freelancer = own projects; client = their projects' shared files + own uploads; admin = read-only, all (same policy as ScopeGuard/Invoices). Missing and forbidden ids both answer "File not found".
- Freelancer renames (extension kept), recategorises, shares/unshares own uploads, deletes any file on their project; clients delete only their own uploads.
- Preview inline for PNG/JPG/WEBP/GIF/PDF only; other types download.
- UI: stats, search (name/project/description), project/category/type/visibility/uploader filters, 5 sorts, pagination keeping filters, upload with progress bar and file checks, detail page with preview, edit, sharing, activity.

### Testing
- New end-to-end suite: 106 checks covering the 15 spec scenarios plus CSRF, escaping, open-redirect, stats, activity log — all passing.
- ScopeGuard (131/131) and Invoices (106/106) suites re-run: passing.

---

## Phase 14: Reports Module (2026-12-03)

### Scope (PRD §5.12)
- New `Report` model, `ReportController`, `app/views/reports/index.php`, `reports.js`, `reports.css`; routes `GET /reports` and `GET /reports/export`. No schema change: read-only queries over projects, tasks, milestones, scope_requests, invoices, payments.
- Access: freelancers see their own projects only; admin sees everyone (read-only); clients are refused ("Freelancers can export"). The ownership condition is applied in SQL as well as by role check.

### Behaviour
- Periods: this month, last 30 days, this quarter, this year, custom (validated; max 5 years). Filters by client and project.
- Projects tab: projects active in the period with task/milestone progress, budget, approved scope-change cost, invoiced, paid, outstanding (lifetime figures), plus totals.
- Financial tab: invoiced (by issue date), collected (by payment date), outstanding, overdue; monthly revenue chart (Chart.js 4.4.1 pinned, data also in a hidden table for screen readers and print); by client; by payment method; invoice and payment lists.
- CSV export (projects, invoices, payments) with UTF-8 BOM, ৳ in headers, TOTAL row, and formula-injection protection (cells starting with = + - @ tab CR get a leading apostrophe).
- PDF = browser Print → Save as PDF, using a print stylesheet; no PDF library added.
- "Today" comes from MySQL `CURDATE()`: XAMPP's php.ini sets Europe/Berlin while MySQL runs on the system timezone, so PHP's date could miss records created today.

### Testing
- New end-to-end suite: 44 checks (screen totals vs seeded sums, date boundaries, validation errors, per-role scoping, guessed ids, CSV content/headers, CSV injection, HTML escaping) — all passing.
- Files (111/111), ScopeGuard (131/131) and Invoices (106/106) suites re-run: passing.
- Known difference: the dashboard revenue chart sums `paid_amount` by invoice issue date; Reports count collections by payment date.

---

## Phase 15: ScopeGuard Visual Redesign (2026-12-03)

- Views and `scope_guard.css` only; routes, forms, CSRF, permissions and data unchanged.
- Light hero (cream-to-blue wash in the app palette) on every ScopeGuard page; a first dark "caution-tape" version was replaced at the user's request. List: approved-scope total, the four statuses as linked stations on a workflow rail (these replace the duplicate status tabs), and status-railed request rows with cost/time "delta stamps".
- New `_track.php`: the 5-step progress track on view, review and edit (current step worded as in progress; rejected requests show ✕ and "Project unchanged").
- Create page gets a "What happens next" panel; edit page now shows flash messages (it previously did not include them).
- Fixed: broken stat-card layout on the list; doubled card gaps on detail pages. AA contrast on primary/approve buttons on these pages; reduced-motion respected.
- Design scored by a separate reviewer agent on screenshots (round 2: 7.65/10, pass mark 7.5). ScopeGuard e2e suite: 131/131.

---

## Phase 16: Public 3D Home Page (2026-12-03)

- `GET /` now goes to a new `HomeController::index`: guests see a public landing page; logged-in users are redirected to `/dashboard` as before. New files: `app/controllers/HomeController.php`, `app/views/home/index.php`, `public/assets/css/home.css`, `public/assets/js/home.js`. No schema or other route changes.
- Look follows the user's reference image: a soft blue and butter-yellow "marble" sky made of drifting blurred clouds plus animated white silk strands (SVG), with frosted-glass cards.
- 3D: a CSS-perspective hero scene (a sample dashboard with floating project, ScopeGuard, invoice and file cards) that tilts with the pointer; feature and audience cards tilt toward the cursor with a light spot; numbered 3D cubes for the four steps. Pure CSS/JS, no new libraries.
- Content describes only modules that exist: what Syncora does (Clients & Leads, Projects/Tasks/Milestones, ScopeGuard, Invoices & Payments, Files, Dashboard & Reports), who it is for (freelancers, developers, small agencies, clients), how it works (4 steps) and how it helps (problem → solution list from the PRD). CTAs link to sign-up as freelancer or client and to the role-picker login.
- Accessibility: skip link, visible focus, decorative layers hidden from screen readers, scene has a text description, reduced-motion turns off all animation, content is never hidden when JavaScript is off. Responsive down to 390px with no sideways scroll.
- CSS/JS links carry `?v=filemtime` so browsers pick up changes.
- Testing: guest `/` → 200; logged-in `/` → 302 to `/dashboard`; checked in the browser at desktop and phone widths. ScopeGuard (131), Invoices (106), Files (111) and Reports (44) suites pass (each on a fresh test DB).

---

## Phase 17: Project Progress Updates (2026-12-03)

- Freelancers (and admins) can post a progress update from the project page: % done (slider + number, 0–100), "how is it going" (On track / At risk / Delayed), "progress so far" (required) and "still pending" (optional). Pending % is shown live as 100 − done.
- Posting saves the update, sets `projects.progress` to the new %, and notifies the client's portal account (`project_update` notification linking to `projects/view?id=…#updates`). All three happen in one transaction.
- The project page shows the update history newest first, with a health badge, a small progress bar, the summary and the pending list. The latest health also appears next to the main progress bar. Clients see the history but not the form.
- New: `database/migrations/2026_12_05_project_updates.sql` (table `project_updates`, cascades on project delete), `Project::addUpdate()`, `Project::getUpdates()`, `Project::HEALTH`, `ProjectController::postUpdate()`, route `POST /projects/updates`, `.pu-*` styles in `projects.css` (its link now has `?v=filemtime`).
- Security: CSRF checked; write access limited to freelancer/admin; ownership checked with the same `findById` scope as the rest of the project pages; all text HTML-escaped; inputs validated server-side (bad input keeps what was typed and shows field errors).
- Testing: new e2e suite, 36 checks (valid post, progress sync, notification, ordering, 0%, decimals, every validation error, other freelancer / client / unrelated client / missing CSRF / unknown project refused, admin allowed, cascade delete). ScopeGuard (131), Invoices (106), Files (111) and Reports (44) still pass.
- Noted, not changed: the project page uses `profile-card-header`, `client-table` and `info-row` classes that no stylesheet defines, so the task table and card headers there are unstyled (pre-existing). `POST /projects/recalculate` has no ownership check (pre-existing).

---

## Phase 18: Milestones Visual Redesign (2026-12-03)

- Index ("Project roadmap"): a light hero with a "Next up" card (it turns red and says "Overdue" when the next milestone is late), a ring showing % reached, and filter pills with counts (All / Upcoming / In progress / Reached / Overdue).
  - A Journey/List toggle sits next to the project filter and search.
  - Journey view: one card per project with a horizontal path of stops. Connectors are green for reached, dashed blue for in progress and dashed red for overdue. Below the path is a compact row list with a one-click "reached" toggle.
  - List view: a table that turns into cards on phones.
- Detail page: a hero with "Milestone N of M", status and due chips, a "Mark as reached" / "Reopen" button and a big countdown tile, then a "Project journey" strip marking "You are here". Below that: "What 'done' means" and a Details panel.
  - The controller now loads the project's other milestones (`$siblings`) for the strip.
- Create/Edit: same hero header and breadcrumbs; form fields unchanged. `.form-hint` was never styled anywhere, so it now has a rule inside the milestone form card.
- New `app/views/milestones/_state.php` (`msState()`, `msNodeIcon()`) shares status, overdue and countdown logic between the index and detail views. `milestones.css` was rewritten. CSS links carry `?v=filemtime`.
- Clients see the roadmap and detail pages without create, toggle, edit or delete controls (checked over HTTP as client c1).
- Testing: checked in the browser (desktop index journey + list, detail, create; narrow width). All PHP lint clean. On narrow screens the journey path scrolls sideways inside its card; the page itself does not.

---

## Phase 19: Dashboard — Task Completion & ScopeGuard Charts (2026-12-03)

- **Task Completion card:** completion rate ("60% · 3 of 5 done"), in-progress, to-do and overdue tiles (overdue turns red when > 0). Below them, a grouped bar chart of tasks added vs completed per week for the last 8 weeks.
- **ScopeGuard Statistics card:** tiles for total requests, approval rate (approved ÷ decided; "—" when nothing is decided yet), approved extra cost and approved extra days. Below them, a horizontal bar chart of requests by status (Pending / Awaiting / Approved / Rejected). With no requests it shows an empty state instead of the chart.
- Both cards link to their modules and have a text description for screen readers.
- **Model:** `Dashboard::getTaskCompletion()`, `Dashboard::getScopeStats()`, and a private `projectScope()` that gives every chart the same role filter (freelancer → own projects, client → own client projects, admin → all).
- **Security fix:** `getMonthlyRevenue()` had no client filter, so a client's dashboard revenue chart showed revenue from every client. It now uses `projectScope()`.
- **CSS:** `.chart-kpis` / `.chart-kpi` tiles wrap to 2 per row in narrow cards. `.charts-grid > .card-box { min-width: 0 }` stops canvases from widening the grid. The dashboard.css link has `?v=filemtime`.
- **Testing:** new dashboard e2e suite, 33 checks:
  - per-role scoping for f1, f2, c1, c2 and admin
  - overdue rules, 8-week window, rate and money formatting
  - the client revenue leak is fixed
  - empty state
  ScopeGuard (131) and Invoices (106) suites still pass. Checked in the browser.
- **Noted, not changed:** the Recent Projects / Priority Tasks row (`.dashboard-columns`) overflows sideways at about 1050px wide (pre-existing).

---

## Phase 20: Profile Management (2026-12-06)

- New **My Profile** page (`GET /profile`), reached by clicking your name or avatar at the bottom of the sidebar. Works for every role.
  - **Account summary:** initial avatar, name, email, role badge, member-since date, and sign-in method (email & password and/or Google).
  - **Personal details** (`POST /profile`): name (required, ≤100), email (valid, ≤150, not used by another account), phone (optional; digits, spaces, + - ( ) .). Saving also updates the name in the sidebar and topbar.
  - **Change password** (`POST /profile/password`): current password must match, new one is ≥ 8 characters and different from the current one, confirmation must match. The new password is stored with `password_hash()` and the session ID is regenerated.
  - Google-only accounts see **Set a Password** without the current-password field, so they can add email login.
- **Security:**
  - The controller only ever edits `Auth::id()`. There is no user ID in the URL or form, so another user's profile can't be reached by changing the URL.
  - CSRF is checked; all output is HTML-escaped; validation is server-side.
  - Failed submits return 422, keep what was typed (except passwords) and mark the field `aria-invalid`.
- **New files:** `ProfileController`, `views/profile/index.php`, `assets/css/profile.css`. Also added `User::findById()`, `User::updateProfile()` and `User::updatePassword()`, plus 3 routes, and the sidebar user block is now a link (`.user-snippet-link`).
- **Testing:** new e2e suite with 45 checks (guest blocked, prefill, update, session name, every validation error, XSS, CSRF, attempt to edit another user ignored, password change, old/new login, Google-only set-password flow, admin and client access). Checked in the browser.

---

## Phase 21: Invoice Payment Reminders (2026-12-06)

- An overdue invoice's red banner now has a **Send reminder** button for the freelancer who owns it.
  - After a confirm dialog, the client gets an in-app notification (`invoice_reminder`): "Payment reminder: INV-… is overdue — ৳X is still due (was due …, N days ago). Please arrange payment.", linking to the invoice.
  - The banner shows when the last reminder was sent.
  - If the client has no portal account, the banner says so instead of showing the button.
- **Rules, enforced on the server in `Invoice::sendReminder()`:**
  - Only the owning freelancer can send (clients and admins get 403; other freelancers' invoices give 404).
  - The invoice must really be overdue (unpaid or not-yet-due → 409).
  - The client needs a portal account (otherwise 409).
  - At most one reminder per invoice per 24 hours (429). This is checked against the database clock inside a row lock, so double-clicks can't send two.
  - CSRF is checked.
- No schema change: reminders are rows in `notifications`, and the "last reminder" time and cooldown are read from them.
- **Files:** `Invoice.php` (`sendReminder`, `lastReminderAt`, `REMINDER_COOLDOWN_HOURS`), `InvoiceController::remind()`, route `POST /invoices/remind`, `invoices/view.php`, `invoices.css`, and `?v=filemtime` on the invoices.css link.
- **Testing:** new e2e suite with 30 checks (button visibility per state, send, message content, cooldown and its expiry, every refusal, CSRF, roles, client sees the notification). The Invoices suite (106) still passes. Checked in the browser.
- **Noted:** PHP and MySQL use different timezones on this machine (the topbar showed Dec 5 while MySQL said Dec 6). That's pre-existing and affects all dates; setting `date.timezone` in php.ini to match MySQL would fix it.

---

## Phase 22: Payment Reminders by Email (2026-12-06)

- Sending a payment reminder now also **emails the client** at their account address. The email has:
  - Subject: "Payment reminder: INV-… is overdue"
  - Greeting, balance, how many days late, and a **View invoice** button linking to the invoice
  - A plain-text version for mail apps that don't show HTML
- The in-app notification is always saved first. The email goes out after the database commit, so a slow or broken mail server never holds the invoice lock or loses the reminder.
- The freelancer's success message says whether the email was delivered, or that email isn't set up yet.
- **New `app/helpers/Mailer.php`:** a small SMTP client (no Composer or PHPMailer; uses PHP's OpenSSL).
  - Supports STARTTLS (587), SSL (465) and plain (local testing) with AUTH LOGIN.
  - 10-second timeout; it never throws, and logs failures without the password.
  - Strips CR/LF from every header value and address (stops header and SMTP injection), encodes UTF-8 subjects and names, dot-stuffs the body, and HTML-escapes the HTML body.
- **Settings:** `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM`, `MAIL_FROM_NAME`, plus `APP_URL` for links. They're documented in `.env.example`; the real values go only in `.env` (git-ignored). With `MAIL_HOST` empty, email is off and reminders stay in-app.
- **Testing:**
  - New email suite, 25 checks, against a local fake SMTP server. It covers AUTH credentials, envelope, headers, subject, text and HTML body, the APP_URL link, the header-injection attempt, HTML escaping, the not-configured case, the server-down case (in-app reminder still saved, no exception, within timeout) and the recovery case.
  - The Reminder (30) and Invoices (106) suites still pass.
- **Not tested:** a real Gmail send (it needs the owner's App Password).

---

## Phase 23: Automatic Payment Reminders (2026-12-06)

- New script `cli/send_reminders.php` sends payment reminders automatically when an overdue invoice reaches **1, 7, 14 and 30 days late** (`Invoice::AUTO_REMINDER_DAYS`).
  - It reuses `Invoice::sendReminder()`, so the same rules apply: owner, still overdue, client has a portal account, 24-hour cooldown, in-app + email.
- **Safe to run often:** an invoice gets a new reminder only when it has had fewer reminders than schedule steps reached. Manual "Send reminder" clicks count, so a client is never double-reminded.
  - Each run sends at most one reminder per invoice. An invoice found 8 days late with no reminders gets one today and the next one tomorrow, not two at once.
- `--dry-run` lists what would be sent without sending. Output ends with "Done: X emailed, Y in-app only, Z skipped, N failed." The exit code is 1 if anything failed.
- **Security:** the script exits with 404 unless run from the command line, so visiting `/Syncora/cli/send_reminders.php` in a browser does nothing.
- **Schedule it** (Windows, once; XAMPP's MySQL must be running at that time). Run in Command Prompt:
  ```
  schtasks /Create /TN "Syncora Payment Reminders" /SC DAILY /ST 09:00 /TR "cmd /c \"C:\xampp\php\php.exe C:\xampp\htdocs\Syncora\cli\send_reminders.php >> C:\xampp\htdocs\Syncora\storage\logs\reminders.log 2>&1\""
  ```
  - Run it now: `schtasks /Run /TN "Syncora Payment Reminders"`
  - Remove it: `schtasks /Delete /TN "Syncora Payment Reminders" /F`
- **Testing:** new suite with 18 checks:
  - step boundaries, dry run
  - every invoice state (1 day, 8 days with and without earlier reminders, all steps done, 29 vs 30 days, paid, not yet due, due today, no portal account, reminded 2h ago)
  - summary output, same-day rerun sends nothing, next-day catch-up, other freelancer's invoice, web access gives 404

---

## Phase 24: Every Notification Also Sent by Email (2026-12-06)

- Every in-app notification is now also emailed to the person it's for (client, freelancer or admin), at their account email. This covers every type in the app:
  - new invoice and payment received
  - payment reminders (manual and automatic)
  - ScopeGuard request submitted, estimate ready, approved and rejected
  - project progress updates
- Done in one place, `Notification::create()`, so any future notification type is emailed automatically.
- **Safety:**
  - Emails are sent when the request ends, after the database work is committed. If an action rolls back or crashes mid-transaction, no email goes out for a notification that never existed.
  - Inactive or suspended users get no email.
  - With email off (no `MAIL_HOST`), the app works exactly as before, in-app only.
  - A broken mail server never breaks the action; the failure is logged.
  - Payment reminders still email right away (so the freelancer's message can say whether it was delivered) and aren't emailed a second time.
- **Shared email layout** `Notification::sendEmail()`: greeting, title, message, and an **Open in Syncora** button linking to the item. The reminder email uses it too, replacing its own template.
- **Testing:** ran the ScopeGuard (131), Invoices (106), Progress updates (36) and Reminder (30) suites with email on and a fake mail server, then checked that every notification produced exactly one email to the right person with the right subject. ScopeGuard 8/8, Invoices 7/7, Progress 4/4, Reminders 3/3 matched. Also ran:
  - the email suite (25)
  - a new edge-case suite (8): commit, rollback, crash, two in one request, inactive user, email off, no double reminder, server down
- **Known limit:** the user waits about a second per email at the end of the action, because sending happens inline. Moving it to a background queue would remove the wait if needed.

---

## Phase 25: Invoice Visual Redesign (2026-12-06)

- **List page:**
  - New hero banner (cream-to-blue) with a **collection rate** meter showing collected, awaiting and overdue as one bar.
  - Rows get a coloured left edge by status, a client initial and a small paid-progress bar under the balance.
  - Status badges get a dot.
  - On phones, the cards keep the status edge.
- **Invoice view:**
  - The document has a status-coloured top band and a bolder "INVOICE" title.
  - The Payment Summary now opens with a large **Balance due** figure ("8 days past due", "Due …" or "Paid in full").
  - The overdue banner is more prominent.
- **Create / edit:**
  - Line items sit in their own panel.
  - The live totals are a dark receipt-style card that stays in view while scrolling (on wide screens).
- No behaviour changes: same forms, filters, actions, JS hooks and print layout. Only `index.php`, `view.php` and `invoices.css` changed.
- **Testing:**
  - Invoices (106), Reminder (30) and Email (25) suites pass.
  - Checked by screenshot: the list, an overdue invoice, the edit form, and the list at phone width (no horizontal overflow).

---

## Phase 26: Fix — Project Recalculate Access Check (2026-12-06)

- **Bug:** `POST /projects/recalculate` only checked that someone was logged in. Any user, including another freelancer or a client, could recalculate the progress of any project by sending its id.
- **Fix:** it now uses the same guards as the other project actions.
  - Clients are refused (read-only).
  - The project must belong to the freelancer (admins can act on any project).
  - Otherwise: "Project not found or access denied."
- **Testing:** new 11-check suite.
  - Covers another freelancer, the project's own client, a missing project, a bad CSRF token, the owner and an admin.
  - Against the old code, 5 checks fail; with the fix, all 11 pass.
  - The Invoices suite (106) still passes.

---

## Phase 27: Fix — One Timezone for PHP and MySQL (2026-12-06)

- **Bug:** PHP used XAMPP's default `Europe/Berlin` (from `php.ini`) while MySQL used the system zone `Asia/Dhaka`, 5 hours apart. For those hours each night the two disagreed on today's date, so:
  - "overdue" checks, reminder days and payment-date limits could be off by a day
  - dates written by PHP didn't match dates written by MySQL
- **Fix:**
  - `env.php` sets PHP's timezone from `APP_TIMEZONE` in `.env`. The default is `Asia/Dhaka`, and an invalid value falls back to it.
  - `Database::connect()` sets MySQL's session `time_zone` to the same offset (e.g. `+06:00`). It uses an offset because XAMPP's MySQL has no named-zone tables.
  - The web app and the reminder script (`cli/send_reminders.php`) both load `env.php`, so both use the same clock.
  - Existing data is unaffected: MySQL was already on Dhaka time, and only PHP's clock moved.
- `.env.example` documents `APP_TIMEZONE`.
- **Testing:**
  - PHP and MySQL report the same date and time for Dhaka and for New York, and an invalid zone falls back to Dhaka.
  - Date-sensitive suites rerun: Invoices, Reminder, Automatic reminders, Email, Notification edge cases, Reports, Dashboard, Project recalculate, ScopeGuard.

---

## Phase 28: Layout Fixes — Dashboard, Projects, Leads (2026-12-06)

- **Dashboard:**
  - At about 1050px wide, the Recent Projects table pushed the page about 400px wider than the screen.
  - Grid items now shrink (`min-width: 0`), so the table scrolls inside its card.
- **Unstyled classes:** the Projects and Leads views used classes no stylesheet defined. They're now in the shared `clients.css`:
  - the task table and task-name links
  - label/value info rows
  - empty-state cards
  - the lead name cell (initials, name, date)
  - row actions
- **Icon-left stat cards:** used by Leads and Invoices; the icons showed as coloured bars. Defined in `dashboard.css`.
- **Form hints:** `.form-hint` now shares the existing `.form-help` style (Leads and Projects forms).
- **Card headers:**
  - On the project and lead pages, the Add Task and Edit Notes buttons dropped below their headings.
  - Fixed per page, so ScopeGuard and invoice card headers are untouched.
- **Filter dropdowns:** the Projects and Leads filters used Bootstrap's `form-control`, which the app doesn't load. They now use `form-select`.
- **Checked:** in the browser, by measured page width and computed styles, with screenshots.

---

## Phase 29: One Currency Across the App (2026-12-06)

- **Before:** Dashboard, Clients, Leads and Projects hard-coded `$`, while Invoices, ScopeGuard and Reports used `Money::format()` (default `৳`).
- **Changed:** 23 amounts, the "($ USD)" form labels, the `$` input prefixes, the revenue chart axis and two dollar icons. All of them now follow `CURRENCY_SYMBOL` through `Money::format()` and `Money::symbol()`.
- **Checked:** no `$` amounts remain on the dashboard. The Dashboard suite's two expected values changed from `$` to `৳`.

---

## Phase 30: Access Audit of the Older Modules (2026-12-06)

- **Method:**
  - New suite: another freelancer, and the project's own (read-only) client, try 84 reads, writes and foreign-key tricks on freelancer 1's clients, leads, projects, tasks, milestones and notifications.
  - Each attack must leave freelancer 1's data unchanged and leak nothing.
- **Found 12 holes:**
  - Another freelancer could:
    - attach their projects to someone else's client, which would then show in that client's portal
    - add tasks and milestones to someone else's project
    - link or convert their leads into someone else's client
  - Clients could create, edit, tick off and delete tasks, even though the UI already treated them as read-only.
- **Fix:**
  - Submitted `project_id`, `client_id`, `customer_id` and `existing_client_id` values are checked against the user's own records, using the existing `getUserProjects()`, `getUserClients()` and `getClientCustomers()`. Admins can still use any.
  - Task writes refuse clients. Their tick-boxes are disabled and status buttons hidden.
- **Testing:**
  - All 84 attacks are blocked. 12 new checks confirm the owner and an admin can still do everything.
  - Regression suites pass:

    | Suite | Checks |
    |---|---|
    | ScopeGuard | 131 |
    | Invoices | 106 |
    | Files | 111 |
    | Reports | 44 |
    | Dashboard | 33 |
    | Profile | 45 |
    | Progress updates | 36 |
    | Recalculate | 11 |

- **Open questions (not changed):**
  - The task "Assign To" list shows every active user's name and email.
  - The client form's portal-login list shows every client account's email.
  - Both are visible to all freelancers. Narrowing them is a product decision.

## Phase 31: Admin User Management (2026-12-06, branch `admin`)

- **Goal:** let an admin view all users, suspend or reactivate them, and change their role. The `suspended` status existed, but nothing set it and nothing checked it at login.
- **Screen (`/admin/users`, admin only, "Administration → Users" in the sidebar):**
  - Stat cards, role tabs, status filter, name/email search, 20 per page.
  - Each row shows role, status, join date, and what the user owns (projects, clients, portal links), so the admin sees what a role change affects.
  - Per row: a role select, and a Suspend or Reactivate button. Both use the existing async forms with a confirm dialog, and the role confirm warns about owned data.
  - An admin cannot change their own role or status, so at least one active admin always remains.
- **Enforcement:**
  - Login (password and Google) refuses any account that is not `active`, with a "suspended" message.
  - `Auth::check()` re-reads the user's role and status once per request. A suspended user's open session ends on their next click, and a role change applies at once with no re-login.
- **First admin:** sign-up never creates admins, so `php cli/make_admin.php <email>` promotes an existing account (CLI only; 404 over the web).
- **Testing:**
  - New suite, 58 checks: non-admins and guests refused; listing and filters; hostile filter values; suspend blocks login and ends the live session; reactivate; role change reaches an open session; self-change refused; invalid role/status; unknown user; CSRF; the CLI script.
  - Regression suites pass:

    | Suite | Checks |
    |---|---|
    | ScopeGuard | 131 |
    | Invoices | 106 |
    | Files | 111 |
    | Reports | 44 |
    | Dashboard | 33 |
    | Profile | 45 |
    | Progress updates | 36 |
    | Reminders | 30 |
    | Notification edge cases | 8 |
    | Recalculate | 11 |
    | Access audit | 96 |

## Phase 32: Pagination on Clients, Leads, Projects and Tasks (2026-12-07, branch `pagination`)

- **Goal:** PRD 5.11 asks for 10 records per page. Invoices, ScopeGuard and Files had it; these four lists showed every record on one page.
- **Change:** a shared `PaginatedList` trait (count + `LIMIT/OFFSET` in one place) and one shared pagination partial with query-only links, so search and filters survive page changes.
- **Testing:** new suite, 74 checks (page sizes, last page, out-of-range pages, filters kept across pages, other users' records never counted). All regression suites pass.

## Phase 33: ScopeGuard AI Estimator (2026-12-07)

- **Goal:** when a client submits a change request, draft the extra hours, cost and timeline impact, and flag whether the request is really out of scope. The freelancer edits it and sends it.
- **Flow:**
  - The freelancer clicks **Draft with AI** on a pending request. It runs on demand, not at submission, so the client never waits and drafts are only paid for when wanted.
  - The model reads the project (description, budget, dates, tasks, milestones, earlier requests) and the request, and returns a verdict (out of scope / in scope / unclear), hours, cost, days, assumptions, risks, questions and a client-facing explanation.
  - **Use this draft** fills the existing estimate form; sending is unchanged.
  - The draft is stored on the request (`ai_draft`, `ai_drafted_at`) and shown only to the freelancer. Attachments are not sent to the AI.
- **Providers:** Google Gemini (`gemini-3.8-flash`, free tier) when `GEMINI_API_KEY` is set, or Claude (`claude-opus-5-5`, with server-side fallback) when `ANTHROPIC_API_KEY` is set. Needs `composer install`. Without a key the panel shows "AI not set up" and nothing else changes.
- **Safeguards:** user text is wrapped as data in the prompt; output must match a strict JSON schema and is clamped before display; 10 drafts per 10 minutes per session; errors become plain messages (bad key, free limit used up, busy, refused, cut off).
- **Testing:** unit 29, page flow 29, fake Claude API 10 and fake Gemini API 15 checks. All regression suites pass.

## Phase 34: Invite Clients to the Portal (2026-12-08, branch `client-invite`)

- **Problem:** a client only saw their projects after the freelancer linked their login by hand, and clients who signed up themselves stayed unlinked with no explanation (ScopeGuard showed "No active projects").
- **Invite flow:**
  - **Invite to Portal** on the client page. The link is emailed when mail is set up; otherwise it is shown once for the freelancer to send.
  - The client opens the link: a new client sets a password; a client with an account enters it. The email is fixed to the invited one, the account is a client account, and the record is linked in the same step.
  - Links last 7 days, work once, stop working when the invite is resent, and only a SHA-256 hash is stored.
- **Also:** ScopeGuard's "No active projects" page now tells the client to ask for their account to be linked.
- **Testing:** new suite, 45 checks (who may invite, CSRF, token reuse, expiry, resend, wrong password, logged in as another account, posted email/role ignored, escaping). Regression suites pass: ScopeGuard 131, access audit 96, admin 58, pagination 74, profile 45, dashboard 33, progress updates 36.
- **Open:** the manual **Link Portal Login** dropdown still lists every client account to every freelancer; it can go now that invites exist.

## Phase 35: MCP Dynamic Form Generator (2026-12-08, branch `mcp`)

- **Goal:** let an AI assistant (Claude Desktop, Claude Code) create client onboarding forms and project surveys inside Syncora without getting around logins or permissions.
- **MCP server** (`mcp/server.php`): a plain PHP stdio JSON-RPC server with no packages, started by the assistant on the user's machine. It has four tools:
  - `create_form_template` (freelancer/admin) always saves a **draft**.
  - `list_form_templates`.
  - `get_form_template`.
  - `submit_form_response` (client only).
  - No tool can publish. The freelancer reviews and publishes on the web page.
- **Login:** a personal MCP token is created on the Profile page. It is shown once, only its SHA-256 hash is stored, and it can be revoked. The token's user is loaded again on every tool call, so revoking it or suspending the account works at once. The tools listed depend on the user's role. Each tool uses the same model rules as the web pages.
- **Forms:**
  - Field types: text, email, number, dropdown, checkbox and textarea, up to 50 fields. The definition and the answers are checked on the server (`FormSchema`).
  - Published forms are visible to all of the freelancer's linked clients. Each client can answer once, and the freelancer is notified.
  - The new **Forms** page lets the freelancer preview, publish, archive, delete, view responses and export them to CSV (with the formula guard).
- **Database:** migration `2026_12_09_mcp_forms.sql` adds `users.mcp_token_hash` (unique) and makes `(form_template_id, client_id)` unique on `form_submissions`.
- **Testing:**
  - New suites: field rules 36 checks, web pages 47 checks, MCP over stdio 41 checks. The MCP suite covers the protocol errors, bad tokens, role filtering, reading other users' forms, drafts, a second answer, suspension, revocation, and that stdout carries only JSON.
  - Regression suites pass: ScopeGuard 131, access audit 96, admin 58, pagination 74, profile 45, invite 45, dashboard 33, progress updates 36.
- **Not built:** a manual drag-and-drop form builder. Forms come from the AI and are edited by asking it for a new draft.
- **Known limit:** if MySQL is down, `Database::connect` prints its HTML error to stdout and the assistant sees a broken reply instead of a clean error.

## Phase 36: JSON API (2026-12-09, branch `main`)

- **Goal:** the REST endpoints listed in PRD §9, for Fetch calls from the app's own pages.
- **Endpoints** (`app/controllers/ApiController.php`):
  - `GET /api/clients` and `POST /api/clients` (freelancer/admin).
  - `GET /api/projects` (clients see only their linked projects).
  - `GET /api/tasks`, `POST /api/tasks`, `PATCH /api/tasks/{id}` (only the fields sent change) and `DELETE /api/tasks/{id}` (freelancer/admin; clients can only read).
  - `POST /api/scope-requests` (client only; attachments still go through the web form).
  - Lists take the same filters as the pages plus `page`, and return `{data, meta: {page, pages, per_page, total}}`. Errors return `{error, errors}` with 400, 401, 403, 404, 405 or 422.
- **Security:**
  - Uses the session login, and each request reloads the user, so a suspended account gets 401 at once.
  - Writes need the CSRF token in an `X-CSRF-Token` header. Logged-in pages expose it as `data-csrf` on the topbar.
  - Every read and write goes through the existing models, so ownership is checked in the same SQL as the web pages.
  - The task `project_id` and `assigned_to` must be ones the user may use.
  - `client_user_id` is not accepted (portal logins are linked by invite), and invite tokens are never returned.
  - ScopeGuard reuses `ScopeGuardController::validateRequest`.
- **Testing:** live HTTP suite, 41 checks: CSRF, role and ownership denials, PATCH keeping unsent fields, progress recalculation, 404/405 JSON, bad JSON, suspension, and that the test data is deleted afterwards.

## Phase 37: Client Payment Updates (2026-12-10, branch `main`)
- **Goal:** let a client report a mobile-wallet payment on an invoice, and let the freelancer confirm or reject it.
- **Flow:**
  - The client fills in "Report a Payment" on the invoice: bKash, Nagad or Rocket; amount; date; TrxID; and optionally the sender number, a receipt (PNG, JPEG, WebP or PDF, up to 5 MB) and a note.
  - The report is pending and does not change the balance. Pending amounts are counted against what is left, so reports cannot add up to more than the balance.
  - The freelancer is notified. Confirming inserts a real payment (reference = TrxID) inside the same locked transaction as manual payments. Rejecting needs a reason. Either way the client is notified.
  - The client can withdraw a pending report.
- **Data:** new `payment_updates` table (`database/migrations/2026_12_10_payment_updates.sql`, also in `database/syncora.sql`).
- **Rules:**
  - A TrxID cannot be reused while a report with it is pending or confirmed, or once a payment carries it. A rejected TrxID may be reported again.
  - Sender numbers are normalised to `01XXXXXXXXX`.
  - Receipts are checked by real MIME type and served only to the invoice's client and its owner.
  - An invoice with pending reports cannot be deleted. Deleting an invoice removes its receipt files.
- **Testing:** live HTTP suite, 56 checks: validation, role and ownership denials, CSRF, receipt access, withdraw, confirm, reject, re-reporting, the over-balance race, the delete guard, HTML escaping and cleanup.
