# Syncora — AI Log

This log shows how I built Syncora with help from AI, phase by phase.
Each phase has three parts:

- **Prompt I gave:** what I asked the AI to do.
- **What AI gave me:** what the AI built.
- **What I changed and why:** what I checked, changed or asked for after that.

---

## Phase 1: Login, Sign-up and Database (2026-11-07)

### Prompt I gave

> Build the login and sign-up system for my PHP and MySQL project Syncora, and create the database with all the tables the CRM will need.

### What AI gave me

- Sign-up and login pages with a shared design.
- `AuthController` and the `User` model. Passwords are saved with `password_hash()`.
- An `Auth` helper for sessions, CSRF tokens and redirects.
- One database connection class (`Database.php`) and a front controller (`public/index.php`) with clean URLs.
- The `syncora` database with tables for users, clients, projects, tasks, leads, milestones, ScopeGuard, invoices, payments, files, forms and activity logs, plus an ER diagram.

### What I changed and why

- I tested sign-up and login with my own account and fixed the database port to match my XAMPP setup, so the app could connect.

---

## Phase 2: Dashboard and Charts (2026-11-07)

### Prompt I gave

> Make a dashboard that shows my numbers after login: clients, projects, tasks, revenue and unpaid invoices, with charts.

### What AI gave me

- A different dashboard for freelancers, clients and admins.
- Six coloured cards: clients, active projects, pending tasks, revenue, outstanding money and ScopeGuard requests.
- A doughnut chart of project status and a bar chart of the last 6 months of revenue (Chart.js).
- Recent projects and priority tasks lists.
- The sidebar and top bar used on every page.
- A "Load Demo Data" button to fill the dashboard with sample data.

### What I changed and why

- I used the demo data to see how the dashboard looks, and later removed it so the app only shows real data (see the maintenance entry on 2026-11-22).

---

## Phase 3: Google Login (2026-11-13)

### Prompt I gave

> Add "Continue with Google" so people can log in or sign up with their Google account.

### What AI gave me

- A `GoogleAuth` helper that sends users to Google and checks the reply safely (with a `state` token).
- Login and sign-up buttons for Google.
- If an account with the same email already exists, the Google login is linked to it.
- A new `google_id` column. The password can now be empty for Google-only users.

### What I changed and why

- I created the Google Client ID and Secret in Google Cloud Console and added the redirect URL, so the button would work on my computer.

---

## Maintenance: Database Would Not Start (2026-11-14)

### Prompt I gave

> My MySQL is not starting and the site says "No connection could be made". Fix it.

### What AI gave me

- Found that some broken MySQL files were stopping MariaDB from starting.
- Removed the broken files and the old lock file, then started MySQL again.
- Made `Database.php` show a friendly error page instead of a long error with private details.

### What I changed and why

- I restarted XAMPP and checked that all pages loaded again.

---

## Phase 4: Choose Your Role (Freelancer / Client / Customer) (2026-11-14)

### Prompt I gave

> On login and sign-up, let the person choose who they are: User (freelancer), Client or Customer.

### What AI gave me

- A role selector on the login and sign-up pages.
- A separate "choose your portal" page.
- The role is checked at login. If someone uses the wrong portal, they see a clear message.
- Dashboards now support the customer role too.

### What I changed and why

- The first selector looked heavy, so I asked for a simpler, modern pill-style switch with clean icons.

---

## Phase 5: Clients (2026-11-22)

### Prompt I gave

> Build the Clients module: add, view, edit and delete clients, with search and filters.

### What AI gave me

- A client list with search, status tabs (active, inactive, archived) and stat cards.
- Add and edit forms with checks on every field.
- A client profile page showing contact details, notes, projects, invoices, and how much was billed and paid.
- Delete with a warning.
- Flash messages (success and error) for every action.

### What I changed and why

- I added a few test clients and checked that one freelancer can't see another freelancer's clients.

---

## Maintenance: Removing the Demo Data (2026-11-22)

### Prompt I gave

> Remove all the demo data and the "Load Demo Data" button. I want to start with real data only.

### What AI gave me

- Cleared all demo records but kept the user accounts.
- Removed the demo button, the demo function and its route.
- Put "+ New Client" and "+ New Project" buttons on the dashboard instead.

### What I changed and why

- Demo numbers were confusing next to my real data, so I wanted a clean start.

---

## Phase 6: Tasks (2026-11-23)

### Prompt I gave

> Build the Tasks module with a list view and a Kanban board, priorities and due dates.

### What AI gave me

- Task list and a 3-column Kanban board (To Do, In Progress, Completed).
- Add, edit, view and delete tasks, with priority and due date.
- One click to change a task's status.
- Overdue tasks are marked.
- When a task is done, the project's progress % updates by itself.

### What I changed and why

- I asked for tasks to be allowed without a project too, so I can keep general to-do items.

---

## Phase 7: Leads (Sales Pipeline) (2026-11-24)

### Prompt I gave

> Build a Leads module to track possible clients, with a Kanban pipeline and a way to convert a lead into a client.

### What AI gave me

- Lead list and a 6-stage pipeline board: New, Contacted, In Discussion, Proposal Sent, Converted, Rejected.
- Drag and drop between stages.
- Numbers on top: total leads, pipeline value, won revenue and win rate.
- A "Convert to Client" button that creates the client (or links an existing one) in one safe step.
- Clients can't open the leads area.

### What I changed and why

- I tried converting a lead and checked that the new client appeared in my Clients list.

---

## Phase 8: Projects (2026-11-24)

### Prompt I gave

> Build the Projects module: create projects for clients with budget, deadline, status and progress.

### What AI gave me

- Projects in a card grid or a table, with search and filters.
- Create, edit and delete projects, linked to a client.
- A project page with a progress bar, its tasks (tick to complete) and its details.
- Status changes: planning, in progress, review, completed.
- A "recalculate progress" action.
- Clients can only view their own projects.

### What I changed and why

- I created a project with tasks and checked that the progress bar moves when I tick tasks.

---

## Phase 9: Milestones and Roadmap (2026-11-28)

### Prompt I gave

> Add milestones so each project can be split into big phases, shown on a roadmap timeline.

### What AI gave me

- A roadmap timeline grouped by project, and a table view.
- Add, edit and delete milestones with a target date.
- One click to move a milestone from pending to in progress to completed.
- Overdue and "due soon" warnings.
- Clients can see milestones but not change them.

### What I changed and why

- I checked the roadmap as a client to make sure the edit buttons are hidden.

---

## Phase 10: ScopeGuard — Change Requests (2026-12-01)

### Prompt I gave

> Build the ScopeGuard module and make sure the code is clean. How it works:
> 1. The client sends a change request describing the extra features they want.
> 2. The freelancer reviews it.
> 3. The freelancer sends an estimate, for example ৳10,000 extra and 7 more days.
> 4. The client approves or rejects it.
> 5. If approved, Syncora updates the project budget and deadline and saves the history.

### What AI gave me

- Clients send change requests on their own projects.
- The freelancer sends an estimate: extra cost, extra days and an explanation.
- The client approves or rejects it. Only the client can decide.
- On approval, the project's budget and deadline update in one safe database step, and the decision is saved in a history.
- A list with stats, tabs, search and pages.

### What I changed and why

- I tested the full flow with a client account and a freelancer account, then pushed it to GitHub.

---

## Phase 11: ScopeGuard Upgrade (2026-12-02)

### Prompt I gave

> Upgrade my ScopeGuard module into a complete change request system. Don't just make a design; build the real backend, database and role rules. Check my existing code first, don't make duplicate files or tables, and keep my Syncora colours.

### What AI gave me

- Attachments on requests (safe file checks, 5 MB limit).
- A separate review page for the client to approve or reject.
- New dates saved for each step, plus a "before and after" copy of the budget and deadline.
- A new notifications system with a bell in the top bar.
- Approving twice is blocked.
- 131 automatic tests, all passing.

### What I changed and why

- After the upgrade the page showed `Unknown column 'sr.attachment_file_id'`, because my database didn't have the new columns yet. I ran the migration and it worked.

---

## Phase 12: Invoices and Payments (2026-12-03)

### Prompt I gave

> Build the full invoice management system.

### What AI gave me

- Invoices with line items, tax, notes, and issue and due dates.
- Automatic numbers like `INV-2026-0001`.
- Money is calculated in cents (`Money` helper), so totals are always exact.
- Full or partial payments, never more than what is owed.
- Status updates by itself: Unpaid, Partially Paid, Paid or Overdue.
- A printable invoice (Print or Save as PDF).
- Clients see their own invoices and get notified about new invoices and payments.

### What I changed and why

- I made a test invoice, recorded part of a payment, then the rest, and checked the status changed to Paid.

---

## Phase 13: Project Files (2026-12-04)

### Prompt I gave

> Build the Files module. Every project should have its own safe space where freelancers and clients can upload, organise, preview, share and download files, like a small Google Drive inside Syncora.

### What AI gave me

- Upload up to 10 files at once (10 MB each).
- Safe file checks and random file names.
- Categories, descriptions, and "private" or "shared with client".
- Preview for images and PDFs; other files download.
- Search, filters and sorting.
- An activity history for each file.

### What I changed and why

- I asked for a card layout where I can see all the files at the bottom, because a plain list was hard to scan.
- Then I asked for a fresh look for the whole module.

---

## Phase 14: Reports (2026-12-03)

### Prompt I gave

> Build a Reports page with project and money reports, filters by date, client and project, and export to CSV and PDF.

### What AI gave me

- Date ranges: this month, last 30 days, this quarter, this year or custom.
- A projects report: progress, budget, extra approved work, invoiced, paid and still owed.
- A money report: invoiced, collected, outstanding, overdue, a monthly chart, and totals by client and by payment method.
- CSV export (safe against spreadsheet tricks) and PDF through the browser's print.
- Freelancers see only their own data, and admins see everything.

### What I changed and why

- I compared the report totals with my invoices to make sure the numbers matched.

---

## Phase 15: New Look for ScopeGuard (2026-12-03)

### Prompt I gave

> Complete the ScopeGuard module and change its design.

### What AI gave me

- A new header and a step-by-step progress track on every ScopeGuard page.
- Request rows with clear cost and time badges.
- A "What happens next" box on the create page.
- Fixed some broken card layouts, and made the buttons easier to read.

### What I changed and why

- The first version was dark with a "caution tape" style. I didn't like it, so I asked for a light design in my own colours.
- At first the new design didn't show in my browser, so I asked again until it appeared.

---

## Phase 16: 3D Home Page (2026-12-03)

### Prompt I gave

> Build a 3D home page that opens before login. Use my image as inspiration (soft background). It should explain what Syncora does, who can use it, and how it helps them.

### What AI gave me

- A public landing page. Logged-in users still go straight to the dashboard.
- A soft blue and yellow sky with moving clouds and silk lines.
- A 3D dashboard scene that tilts with the mouse, and cards that tilt too.
- Sections: what Syncora does, who it is for, how it works (4 steps) and how it helps.
- Works on phones and respects "reduce motion" settings.

### What I changed and why

- I changed the white background to soft yellow, because white didn't match the soft look I wanted.

---

## Phase 17: Project Progress Updates (2026-12-03)

### Prompt I gave

> Let the freelancer post updates on a project: what percent is done, what is still pending, and how the work is going.

### What AI gave me

- An update form on the project page: % done, status (On track, At risk or Delayed), work done and still pending.
- Posting updates the project's progress bar.
- The client gets a notification.
- An update history, newest first. Clients can read it but not post.

### What I changed and why

- The AI noticed two old problems (some missing styles and an access hole in "recalculate"). I fixed them later, in Phases 26 and 28.

---

## Phase 18: New Look for Milestones (2026-12-03)

### Prompt I gave

> Change the design of the milestones pages.

### What AI gave me

- A "Next up" card that turns red when a milestone is late, and a ring showing how much is done.
- A "journey" view: each project is a path of stops (green = done, blue = in progress, red = late).
- The detail page shows "Milestone 2 of 5", a countdown and "You are here" on the path.
- A table view that turns into cards on phones.

### What I changed and why

- I checked it as a client to make sure clients still can't edit milestones.

---

## Phase 19: More Dashboard Charts (2026-12-03)

### Prompt I gave

> Complete the dashboard. It already has stats and charts for project status and revenue. Add task-completion and ScopeGuard charts.

### What AI gave me

- A Task Completion card: completion %, in progress, to do, overdue, and a weekly chart of tasks added and completed.
- A ScopeGuard card: total requests, approval rate, approved extra money and days, and a chart by status.
- Fixed a privacy bug: a client's revenue chart was showing other clients' money.

### What I changed and why

- The AI noticed the dashboard got too wide at some screen sizes. I asked for that fix later, in Phase 28.

---

## Phase 20: My Profile (2026-12-06)

### Prompt I gave

> Build the profile management page.

### What AI gave me

- A "My Profile" page for every role.
- Change name, email and phone.
- Change password (the current one must match). Google-only users can set a password.
- Users can only ever edit their own profile.

### What I changed and why

- I asked the AI to stop adding its own name as co-author in my Git commits. I want the commits to show only my account.

---

## Phase 21: Payment Reminders (2026-12-06)

### Prompt I gave

> How can I make my invoices more advanced?

Then I picked one idea:

> Add payment reminders: a "Send reminder" button on overdue invoices that notifies the client.

### What AI gave me

- A "Send reminder" button on overdue invoices.
- The client gets a notification with the amount and how many days late it is.
- Only one reminder per invoice every 24 hours.
- The page shows when the last reminder was sent.

### What I changed and why

- The AI found that PHP and MySQL used different time zones. I asked for that fix later, in Phase 27.

---

## Phase 22: Reminders by Email (2026-12-06)

### Prompt I gave

> Make sure the reminder also goes directly to the client's email.

### What AI gave me

- A small built-in email sender (`Mailer.php`) that works with Gmail and other SMTP servers.
- The reminder email has the amount, the days late and a "View invoice" button.
- If email isn't set up, the reminder still works inside the app.

### What I changed and why

- I added the email settings in `.env.example` so I know what to fill in.

---

## Phase 23: Automatic Reminders (2026-12-06)

### Prompt I gave

> I want payment reminders to go out automatically. Share your plan with me first.

Then:

> Let's build it.

### What AI gave me

- A script (`cli/send_reminders.php`) that sends reminders when an invoice is 1, 7, 14 and 30 days late.
- It never sends twice, and it counts the reminders I sent by hand.
- A "dry run" mode to see what would be sent.
- The Windows command to run it every day at 9 AM.

### What I changed and why

- I asked to see the plan first, then approved it before any code was written.

---

## Phase 24: Every Notification by Email (2026-12-06)

### Prompt I gave

> Make sure users and clients get every update and notification by email too.

### What AI gave me

- Every notification is now also emailed: new invoice, payment, reminders, ScopeGuard steps and project updates.
- Emails are sent only after the action is saved, so no email goes out for something that failed.
- Suspended users get no email.

### What I changed and why

- I tested it by sending a ScopeGuard request and checking that the freelancer got the email.

---

## Phase 25: New Look for Invoices (2026-12-06)

### Prompt I gave

> Change the design of the invoice pages.

### What AI gave me

- A new header with a "collection rate" bar (collected, waiting, overdue).
- Coloured edges by status and small "paid" progress bars on each row.
- A big "Balance due" number on each invoice.
- A receipt-style totals card that stays visible while you edit.

### What I changed and why

- I checked it on my phone screen size to make sure nothing spills off the page.

---

## Phase 26: Fix — Project Recalculate Security Hole (2026-12-06)

### Prompt I gave

> There is a security hole: `/projects/recalculate` doesn't check who owns the project, so anyone logged in can use it on someone else's project. Fix it.

### What AI gave me

- The action now checks the owner, like all the other project actions.
- Clients are refused, and other freelancers get "not found".
- 11 tests prove it.

### What I changed and why

- Nothing more; the fix worked.

---

## Phase 27: Fix — One Time Zone (2026-12-06)

### Prompt I gave

> PHP and MySQL show different dates. This can make invoices "overdue" a day early or late. Use one time zone for both, Asia/Dhaka.

### What AI gave me

- PHP and MySQL now both use `Asia/Dhaka`, set in `.env` (`APP_TIMEZONE`).
- The reminder script uses the same clock.
- Existing data was not affected.

### What I changed and why

- I asked how many files were changed, then pushed them one by one.

---

## Phase 28: Layout Fixes (2026-12-06)

### Prompt I gave

> Fix these small layout bugs: the dashboard gets too wide at about 1050px, some styles are missing on project pages, and hint text under form fields isn't styled. On the Leads list, the stat icons look like coloured bars and the "NA" avatar overlaps the name.

### What AI gave me

- The dashboard table now scrolls inside its card instead of widening the page.
- Added the missing styles for tables, info rows, empty states and lead names.
- Fixed the stat card icons and the form hint text.
- Fixed buttons dropping under their headings, and the filter dropdowns.

### What I changed and why

- I asked the AI to test the fixes before pushing them.

---

## Phase 29: One Currency Everywhere (2026-12-06)

### Prompt I gave

> The dashboard, leads and project budget show $, but invoices use ৳. Use one currency for the whole app.

### What AI gave me

- All 23 money amounts, labels, input signs and the chart axis now use the app's currency (৳ by default).
- The currency can be changed in one place: `CURRENCY_SYMBOL` in `.env`.

### What I changed and why

- I chose ৳ because my clients are in Bangladesh.

---

## Phase 30: Security Check of the Older Modules (2026-12-06)

### Prompt I gave

> I fixed the recalculate hole, but the other pages may have the same mistake. Do a quick security check.

### What AI gave me

- Tried 84 attacks as another freelancer and as a client.
- Found and fixed 12 holes. For example, another freelancer could add tasks to my project, and clients could edit tasks.
- Now every project, client and lead ID sent in a form is checked against the user's own records.
- All 84 attacks are now blocked.

### What I changed and why

- I kept the "Assign To" list as it is for now, and decided to review it later.

---

## Phase 31: Admin User Management (2026-12-06)

### Prompt I gave

> Build admin user management: a screen to view users, suspend them and change their role. Build it in a new branch named `admin`.

### What AI gave me

- An admin-only "Users" page with search, filters and stats.
- Suspend or reactivate any user, and change their role.
- A suspended user is logged out on their next click.
- An admin can't change their own role, so there is always at least one admin.
- A command-line script (`cli/make_admin.php`) to make the first admin.

### What I changed and why

- I asked to make the admin area look different from other users, so admins know where they are.
- The colour was too strong, so I asked to change it back to normal and keep only the ADMIN badge.

---

## Phase 32: Pages of 10 (Pagination) (2026-12-07)

### Prompt I gave

> Add pagination (10 per page) to Clients, Leads, Projects and Tasks, like Invoices, ScopeGuard and Files already have.

### What AI gave me

- One shared pagination system for all four lists.
- Search and filters stay the same when you change page.
- 74 tests.

### What I changed and why

- I asked how many files changed, then pushed.

---

## Phase 33: ScopeGuard AI Estimator (2026-12-07)

### Prompt I gave

> Build a ScopeGuard AI estimator. When a client sends a change request, the AI reads the project scope and the request, and drafts the extra hours, cost and time. It also says if the request is really outside the original scope. The freelancer edits it and sends it.

### What AI gave me

- A "Draft with AI" button for the freelancer.
- The AI reads the project and the request, then suggests: in or out of scope, hours, cost, days, risks and questions.
- "Use this draft" fills in the estimate form, and the freelancer can edit before sending.
- The client never sees the AI draft.
- A limit of 10 drafts per 10 minutes.

### What I changed and why

- I didn't want to pay for an AI API, so I asked for a free one. Google Gemini's free version was added.
- I installed Composer on my computer to get the AI packages working.

---

## Phase 34: Invite Clients to the Portal (2026-12-08)

### Prompt I gave

> There is a problem: my client can't see the project, can't add anything and can't use ScopeGuard, even though he is my client. Is this how a CRM works? Fix it.

Then:

> Yes, build it. Run the migration and push.

### What AI gave me

- An "Invite to Portal" button on the client page.
- The client gets a link (by email, or I copy it) that works for 7 days.
- New clients set a password; existing clients just log in. The account is linked automatically.
- The link works only once.

### What I changed and why

- I found this problem myself while testing with a real client account. The client's login wasn't connected to my client record, so the invite link was the fix.

---

## Phase 35: MCP Form Generator (AI Assistant) (2026-12-08)

### Prompt I gave

> Make a plan for the MCP dynamic form generator.

Then:

> Create a branch named `mcp` and build the MCP form generator: an MCP server that lets an AI assistant create client onboarding forms and project surveys inside Syncora, without skipping logins and permissions.

### What AI gave me

- An MCP server (`mcp/server.php`) with 4 tools: create a form, list forms, read a form and submit an answer.
- The AI can only create drafts. I publish forms myself on the website.
- A personal MCP token from the Profile page. It is shown once and can be cancelled.
- A new Forms page: preview, publish, archive, see answers and export them to CSV.
- Field types: text, email, number, dropdown, checkbox and long text.

### What I changed and why

- 2026-12-09: I asked for the MCP token to hide itself after I copy it, so it isn't left on the screen.
- 2026-12-10: forms were being saved on my local database, so I connected MCP to the live (Railway) database too.

---

## Phase 36: JSON API (2026-12-09)

### Prompt I gave

> Go to the main branch and build the JSON API from my PRD: `/api/clients`, `/api/projects`, `/api/tasks` and `/api/scope-requests`.

### What AI gave me

- API routes that return JSON for clients, projects, tasks and ScopeGuard requests.
- They use the same login and permissions as the website.
- Changes need the CSRF token.
- Clear error codes (401, 403, 404, 422).
- 41 tests.

### What I changed and why

- I asked to push it to main.

---

## Phase 37: Client Payment Updates (2026-12-10)

### Prompt I gave

> Add a payment update system in the client invoice.

I chose: **the client reports the payment**, using **bKash, Nagad or Rocket**.

### What AI gave me

- A "Report a Payment" form for the client: method, amount, date, TrxID, the sending number, a receipt and a note.
- The freelancer gets a notification, then confirms (it becomes a real payment) or rejects it with a reason.
- The client can withdraw a report while it is pending.
- The same TrxID can't be used twice, and reports can't add up to more than the bill.
- 56 tests.

### What I changed and why

- I chose only bKash, Nagad and Rocket, because that is how my clients pay.
- On the live site, invoices showed an error because the new table wasn't on Railway yet. I learned to run the database migration on Railway before pushing new code.

---

## Phase 38: Golden 3D Login Background (2026-12-10)

### Prompt I gave

> Change the plain background to a yellow style and add a little 3D.

### What AI gave me

- A warm golden background with moving waves and small sparkles.
- A raised login card with soft shadows.
- A 3D button that presses down when you click it.

### What I changed and why

- At first I couldn't see the change on the live site. Railway hadn't deployed it yet, so I deployed the latest commit and then it looked good.

---

## Phase 39: README — User Guide and Deployment (2026-12-10)

### Prompt I gave

> Add a user guide to the README.

Then:

> Add how I deployed the project to the README.

### What AI gave me

- A User Guide: getting started, plus steps for freelancers, clients and admins.
- A Deployment section: how the Docker file works, the Railway steps, the settings needed and how to update the live site.

### What I changed and why

- I removed the "Live Demo" section from the README myself, because the link is already at the top.

---

## Phase 40: Fix — Customer Role and Dashboard Numbers (2026-12-11)

### Prompt I gave

> There is a bug in the user dashboard. Fix it.

### What AI gave me

- Customers were treated like freelancers: they saw "New Client" and "New Project" and could open Clients and Leads. Now they are treated like clients everywhere (9 places).
- The client dashboard counted only one linked account. Now it counts all of them.
- The revenue chart said "$". Now it uses my currency.

### What I changed and why

- I asked the AI to explain what it did in simple words, then pushed the fix.

---

## Phase 41: Emails Through Brevo — Tried and Removed (2026-12-11)

### Prompt I gave

> Make the invite email go directly to the client's inbox.

### What AI gave me

- Explained that Railway's free plan blocks normal email sending (SMTP).
- Added an option to send emails through Brevo's web API instead.

### What I changed and why

- Brevo's verification didn't reach me, so I couldn't use it. I asked to remove the Brevo change.
- For now, if email isn't set up, the invite link shows on screen and I send it to the client myself.
