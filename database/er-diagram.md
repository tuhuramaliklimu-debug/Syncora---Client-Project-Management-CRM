# Syncora — Entity Relationship (ER) Diagram

This document illustrates the database relationships for **Syncora**, centered around the core entities (`users`, `clients`, `customers`, `projects`, and `tasks`) and extended CRM modules.

```mermaid
erDiagram
    USERS ||--o{ CLIENTS : "manages (user_id)"
    USERS ||--o| CLIENTS : "login account (client_user_id)"
    USERS ||--o{ CUSTOMERS : "manages (user_id)"
    CLIENTS ||--o{ CUSTOMERS : "has contacts (client_id)"
    USERS ||--o{ PROJECTS : "owns (user_id)"
    CLIENTS ||--o{ PROJECTS : "assigned to (client_id)"
    CUSTOMERS ||--o{ PROJECTS : "primary contact (customer_id)"
    PROJECTS ||--o{ TASKS : "contains (project_id)"
    USERS ||--o{ TASKS : "assigned to (assigned_to)"

    USERS ||--o{ LEADS : "manages"
    CLIENTS ||--o{ LEADS : "converted from"

    PROJECTS ||--o{ MILESTONES : "tracks"
    PROJECTS ||--o{ SCOPE_REQUESTS : "receives"
    USERS ||--o{ SCOPE_REQUESTS : "submits"
    SCOPE_REQUESTS ||--o{ SCOPE_REQUEST_HISTORY : "tracks history"
    USERS ||--o{ SCOPE_REQUEST_HISTORY : "logged by"
    PROJECT_FILES |o--o{ SCOPE_REQUESTS : "attached to (attachment_file_id)"
    USERS |o--o{ SCOPE_REQUESTS : "decided by (decided_by)"
    USERS ||--o{ NOTIFICATIONS : "receives"

    PROJECTS ||--o{ INVOICES : "billed by"
    CLIENTS ||--o{ INVOICES : "billed to"
    INVOICES ||--o{ INVOICE_ITEMS : "contains"
    INVOICES ||--o{ PAYMENTS : "receives"

    PROJECTS ||--o{ PROJECT_FILES : "stores"
    USERS ||--o{ PROJECT_FILES : "uploaded by"

    USERS ||--o{ ACTIVITY_LOGS : "performed by"
    USERS ||--o{ FORM_TEMPLATES : "creates"
    FORM_TEMPLATES ||--o{ FORM_SUBMISSIONS : "records"
    CLIENTS ||--o{ FORM_SUBMISSIONS : "submits"
```

## Core Table Summaries

| Table | Primary Key | Key Foreign Keys | Purpose |
|---|---|---|---|
| `users` | `id` | None | System logins for Admins, Freelancers, and Clients |
| `clients` | `id` | `user_id` &rarr; `users`, `client_user_id` &rarr; `users` | Business clients managed by freelancers |
| `customers` | `id` | `user_id` &rarr; `users`, `client_id` &rarr; `clients` | Individual customer / contact directory |
| `projects` | `id` | `user_id` &rarr; `users`, `client_id` &rarr; `clients`, `customer_id` &rarr; `customers` | Client projects, tracking budgets, dates, and progress |
| `tasks` | `id` | `project_id` &rarr; `projects`, `assigned_to` &rarr; `users` | Action items, priorities, deadlines, and statuses |

