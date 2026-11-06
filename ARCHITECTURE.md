# Syncora — System Architecture

## 1. Architecture Overview

Syncora is a web-based Client and Project Management CRM designed for freelancers, developers, and small agencies.

The system follows a **layered architecture** using:

- **Frontend:** HTML, CSS, JavaScript, Bootstrap
- **Backend:** PHP with Object-Oriented Programming (OOP)
- **Database:** MySQL
- **Database Communication:** PDO with prepared statements
- **Charts:** Chart.js
- **Asynchronous Requests:** JavaScript Fetch API
- **AI Integration:** MCP (Model Context Protocol) for the Dynamic Form Generator

The architecture separates presentation, business logic, database operations, and external integrations to make the application easier to maintain, test, and extend.

## 2. High-Level Architecture

```mermaid
flowchart TB
    U[User: Admin / Freelancer / Client]

    subgraph Frontend["Presentation Layer"]
        UI[HTML + Bootstrap + CSS]
        JS[JavaScript]
        FETCH[Fetch API]
        CHART[Chart.js]
    end

    subgraph Backend["Application Layer - PHP OOP"]
        ROUTE[Routing]
        AUTH[Authentication & Authorization]
        CTRL[Controllers]
        SERVICE[Business Logic / Services]
        MODEL[Models]
        API[JSON API]
    end

    subgraph Data["Data Layer"]
        PDO[PDO Database Connection]
        DB[(MySQL Database)]
        STORAGE[Secure File Storage]
    end

    subgraph External["External Integration"]
        MCP[MCP Server]
        AI[AI Assistant]
    end

    U --> UI
    UI --> JS
    JS --> FETCH
    JS --> CHART
    UI --> ROUTE
    FETCH --> API
    ROUTE --> AUTH
    AUTH --> CTRL
    API --> CTRL
    CTRL --> SERVICE
    SERVICE --> MODEL
    MODEL --> PDO
    PDO --> DB
    SERVICE --> STORAGE
    AI <--> MCP
    MCP --> SERVICE
```

## 3. Architecture Layers

### 3.1 Presentation Layer

This is the part users interact with.

**Technologies:**
- HTML for page structure
- CSS and Bootstrap for styling and responsive layouts
- JavaScript for interactive features
- Fetch API for asynchronous communication
- Chart.js for dashboard charts

**Responsibilities:**
- Display dashboards and application pages.
- Provide forms for creating and updating records.
- Display validation messages and error notifications.
- Show loading indicators during Fetch requests.
- Display project progress, charts, and reports.

The frontend should not directly communicate with the MySQL database. All data operations must go through the PHP backend.

### 3.2 Application Layer

The application layer contains the main PHP logic and follows OOP principles.

It is divided into the following components:

**Controllers**

Controllers receive requests, validate input, call the appropriate services, and return responses.

Examples:
- `AuthController`
- `ClientController`
- `ProjectController`
- `TaskController`
- `ScopeRequestController`
- `InvoiceController`
- `DashboardController`

**Services**

Services contain business rules and application workflows.

Examples:
- `AuthService`
- `ProjectService`
- `ScopeGuardService`
- `InvoiceService`
- `ReportService`
- `ProgressService`

For example, `ScopeGuardService` handles change-request approval and updates the project budget and deadline only after valid approval.

**Models**

Models communicate with the database and represent application data.

Examples:
- `User`
- `Client`
- `Project`
- `Task`
- `Milestone`
- `Invoice`
- `ScopeRequest`

**Helpers**

Reusable functions and shared functionality.

Examples:
- Input validation
- CSRF protection
- Session management
- Response formatting
- File validation
- Permission checking

### 3.3 Data Layer

The data layer manages communication between PHP and MySQL.

**Main components:**
- PDO database connection
- Database models
- SQL queries
- Transactions
- Foreign key relationships

All user-controlled database queries must use PDO prepared statements.

Database transactions should be used for operations that must succeed or fail together, such as approving a ScopeGuard request and updating a project's budget and deadline.

### 3.4 File Storage Layer

Syncora allows users to upload project-related files.

Examples:
- Project documents
- Design files
- Requirement documents
- Client attachments

Files should be stored outside the publicly accessible web directory whenever possible.

PHP should handle authorized file downloads instead of exposing private file paths directly.

## 4. Proposed Project Directory Structure

```text
syncora/
│
├── app/
│   ├── config/
│   │   ├── Database.php
│   │   └── app.php
│   │
│   ├── controllers/
│   │   ├── AuthController.php
│   │   ├── ClientController.php
│   │   ├── ProjectController.php
│   │   ├── TaskController.php
│   │   ├── ScopeRequestController.php
│   │   ├── InvoiceController.php
│   │   └── DashboardController.php
│   │
│   ├── models/
│   │   ├── User.php
│   │   ├── Client.php
│   │   ├── Project.php
│   │   ├── Task.php
│   │   ├── Invoice.php
│   │   └── ScopeRequest.php
│   │
│   ├── services/
│   │   ├── AuthService.php
│   │   ├── ProjectService.php
│   │   ├── ScopeGuardService.php
│   │   ├── InvoiceService.php
│   │   └── ProgressService.php
│   │
│   ├── helpers/
│   │   ├── Validator.php
│   │   ├── Auth.php
│   │   ├── Csrf.php
│   │   └── Response.php
│   │
│   └── views/
│       ├── layouts/
│       ├── auth/
│       ├── clients/
│       ├── projects/
│       ├── tasks/
│       ├── invoices/
│       └── dashboard/
│
├── public/
│   ├── index.php
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   └── images/
│   └── .htaccess
│
├── routes/
│   ├── web.php
│   └── api.php
│
├── database/
│   ├── syncora.sql
│   └── er-diagram.md
│
├── storage/
│   ├── uploads/
│   └── reports/
│
├── mcp/
│   ├── server.php
│   └── tools/
│
├── docs/
│   ├── proposal.md
│   ├── technical-documentation.md
│   ├── architecture.md
│   └── user-guide.md
│
├── vendor/
│
├── .env
├── .gitignore
├── AI_LOG.md
├── README.md
└── composer.json
```

**Note:** This is the proposed structure. It can be adjusted as implementation progresses. The `public/` directory should be configured as the web server's document root. Private configuration files, storage, and source code should not be publicly accessible.

## 5. Main Application Modules

| Module | Main responsibilities |
|---|---|
| Authentication | Signup, login, logout, password management |
| User Management | Profile updates and role management |
| Client Management | Create, update, delete, search clients |
| Lead Management | Track leads and convert them into clients |
| Project Management | Create projects and manage project details |
| Task Management | Assign tasks, priorities, and deadlines |
| Milestone Management | Track important project stages |
| ScopeGuard | Handle project change requests and approvals |
| Invoice Management | Create invoices and record payments |
| File Management | Upload and securely download project files |
| Dashboard | Display statistics and charts |
| Reports | Export project and financial reports |
| Dynamic Form Generator | Generate custom forms through MCP |

## 6. User Roles and Access Control

Syncora supports three main roles.

### Admin
- Manage platform users.
- View overall platform statistics.
- Monitor application activity.
- Access the admin dashboard.

### Freelancer
- Manage their own clients and leads.
- Create and manage projects.
- Assign tasks and milestones.
- Review client change requests.
- Create invoices and record payments.
- Upload and manage project files.
- View business analytics.

### Client
- View their assigned projects.
- Track project progress.
- View shared files.
- Submit change requests.
- Approve or reject estimated changes.
- View invoices and payment information.

**Authorization rule:** Every protected backend request must verify the logged-in user's role and ownership of the requested resource. Hiding a button in the frontend is not sufficient security.

## 7. Important System Workflows

### 7.1 Authentication Workflow

```mermaid
flowchart TD
    A[User opens login page]
    B[Enters email and password]
    C[PHP validates input]
    D[Find user in database]
    E{Password verified?}
    F[Create secure session]
    G[Redirect to role dashboard]
    H[Show login error]

    A --> B --> C --> D --> E
    E -->|Yes| F --> G
    E -->|No| H
```

- Passwords are stored using PHP `password_hash()`.
- Login verification uses `password_verify()`.
- Session IDs should be regenerated after successful login.
- Protected pages require an authenticated session.

### 7.2 ScopeGuard Workflow

ScopeGuard is Syncora's signature feature. It manages changes requested after a project has started.

```mermaid
flowchart TD
    A[Client opens project]
    B[Submits change request]
    C[Freelancer reviews request]
    D[Freelancer estimates extra cost and time]
    E[Client reviews estimate]
    F{Client decision}
    G[Approve request]
    H[Reject request]
    I[Update project budget and deadline]
    J[Save decision history]

    A --> B --> C --> D --> E --> F
    F -->|Approve| G --> I --> J
    F -->|Reject| H --> J
```

**Important business rule:**

The project budget and deadline must not change when a request is merely submitted or estimated. They are updated only after the authorized client approves the estimate.

The approval process should use a database transaction to keep the request decision and project update consistent.

### 7.3 Project Progress Workflow

Project progress is calculated from task completion.

Example formula:

\[
Progress = \frac{Completed\ Tasks}{Total\ Tasks}\times 100
\]

If a project has no tasks, its progress should be handled safely rather than dividing by zero.

This calculation will be implemented independently without AI assistance and documented in `AI_LOG.md`.

### 7.4 Fetch API Workflow

The Fetch API allows the frontend to communicate with PHP without reloading the entire page.

Example: Updating a task status.

```mermaid
sequenceDiagram
    participant U as User
    participant F as Frontend
    participant A as PHP JSON API
    participant D as MySQL

    U->>F: Changes task status
    F->>A: Sends Fetch request
    A->>A: Checks session and permissions
    A->>D: Updates task
    D-->>A: Returns result
    A-->>F: Returns JSON response
    F-->>U: Updates task and displays message
```

Example API endpoints:

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/api/projects` | Retrieve projects |
| GET | `/api/tasks` | Retrieve tasks |
| POST | `/api/tasks/status` | Update task status |
| GET | `/api/dashboard/stats` | Retrieve dashboard statistics |
| POST | `/api/scope-requests` | Submit a change request |
| POST | `/api/scope-requests/decision` | Approve or reject a request |

All endpoints must validate input, check authorization, and return appropriate JSON responses and HTTP status codes.

## 8. Database Architecture

MySQL is the main database system.

The proposed database contains the following tables:

1. `users`
2. `clients`
3. `leads`
4. `projects`
5. `tasks`
6. `milestones`
7. `scope_requests`
8. `scope_request_history`
9. `invoices`
10. `invoice_items`
11. `payments`
12. `project_files`
13. `activity_logs`
14. `form_templates`
15. `form_submissions`

### Main Relationships

- One freelancer can manage multiple clients.
- One client can have multiple projects.
- One project can contain multiple tasks and milestones.
- One project can have multiple ScopeGuard requests.
- One ScopeGuard request can have multiple history records.
- One project can have multiple invoices.
- One invoice can contain multiple invoice items and payments.
- One project can contain multiple uploaded files.
- One form template can have multiple submissions.

The detailed column definitions, foreign keys, indexes, and ER diagram will be maintained in the technical documentation and database design files.

## 9. MCP Architecture — Dynamic Form Generator

MCP integration is an optional advanced feature of Syncora.

It allows a compatible AI assistant to interact with Syncora through clearly defined tools.

**Example user request:**

"Create a project requirement form for a website client. Ask about business name, target audience, preferred colors, required pages, budget, and deadline."

### Proposed MCP tools

| Tool | Purpose |
|---|---|
| `create_form_template` | Create a custom form |
| `get_form_template` | Retrieve a form |
| `list_form_templates` | List available forms |
| `submit_form_response` | Save a form submission |

### MCP Workflow

```mermaid
flowchart TD
    A[User describes required form]
    B[AI Assistant]
    C[MCP Server]
    D[Validate tool request]
    E[PHP Application Services]
    F[MySQL Database]
    G[Return generated form]

    A --> B --> C --> D --> E --> F
    F --> E --> G
    G --> B
```

MCP tools must respect Syncora's authentication and authorization rules. They must not bypass normal application permissions.

MCP integration will be developed after the main application is functional.

## 10. Security Architecture

Security is an important part of Syncora.

| Security measure | Implementation |
|---|---|
| Password security | `password_hash()` and `password_verify()` |
| SQL injection prevention | PDO prepared statements |
| Authentication | PHP sessions |
| Authorization | Role and resource ownership checks |
| CSRF protection | CSRF tokens for state-changing requests |
| XSS prevention | Escape output using `htmlspecialchars()` |
| File upload security | MIME, extension, size validation and randomized filenames |
| Session security | Regenerate session ID after login and configure secure cookie settings |
| Error handling | Friendly user messages and server-side error logging |
| Financial consistency | Database transactions for critical operations |

Private files must be served through an authorized PHP endpoint.

## 11. Dashboard and Reporting Architecture

The dashboard retrieves real statistics from MySQL through PHP services and controllers.

### Freelancer Dashboard
- Total clients
- Active projects
- Completed projects
- Pending tasks
- Total revenue
- Outstanding invoices

### Admin Dashboard
- Total registered users
- Total freelancers and clients
- Total projects
- Platform activity

### Charts
Chart.js will display:
- Monthly revenue
- Project status distribution
- Task completion statistics
- ScopeGuard request statistics

Reports may be exported as CSV or PDF.

Dashboard statistics must come from actual database records rather than hardcoded values.

## 12. Development and Deployment Architecture

### Development Environment

- Operating System: Windows
- Local Server: XAMPP
- Backend: PHP
- Database: MySQL
- Database Management: phpMyAdmin
- Code Editor: Visual Studio Code
- Version Control: Git and GitHub
- Browser: Chrome

### Local Setup

1. Install XAMPP and start Apache and MySQL.
2. Place the project in the appropriate development directory.
3. Create the Syncora database using phpMyAdmin.
4. Import `database/syncora.sql`.
5. Configure database credentials in the environment configuration.
6. Install required Composer dependencies.
7. Configure the web server to serve the `public/` directory.
8. Open Syncora in the browser.
9. Create an account and test the application.

### Deployment Considerations

For production deployment:
- Use HTTPS.
- Store secrets outside the public directory.
- Disable public error display.
- Keep private uploads outside the web root.
- Configure database permissions.
- Use environment variables for credentials.
- Back up the database regularly.

## 13. Testing Strategy

The following areas will be tested during development:

- Authentication and session management.
- Role-based access and resource ownership.
- Client, project, and task CRUD operations.
- Search, filtering, and pagination.
- Fetch API responses and loading states.
- ScopeGuard approval and rejection.
- Invoice totals and payment calculations.
- File upload and download permissions.
- Dashboard calculations.
- Responsive layouts.
- SQL injection, XSS,