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
