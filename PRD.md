# Product Requirements Document (PRD)
# Syncora — Client & Project Management CRM

| Document Information | Details |
|---|---|
| Product Name | Syncora |
| Product Type | Web-Based Application |
| Document Version | 1.0 |
| Status | Planned |
| Development Timeline | 1 Month |
| Primary Users | Freelancers, Developers, Small Agencies, Clients |
| Backend | PHP (Object-Oriented Programming) |
| Frontend | HTML, CSS, JavaScript, Bootstrap |
| Database | MySQL |
| Additional Technologies | Fetch API, Chart.js, Composer, MCP |

---

# 1. Product Overview

## 1.1 Introduction

Syncora is a web-based Client and Project Management platform designed for freelancers, software developers, and small agencies.

Managing multiple clients, projects, deadlines, tasks, documents, and payments through separate applications can become difficult. It can lead to missed deadlines, poor organization, payment tracking problems, and misunderstandings between freelancers and clients.

Syncora aims to solve these problems by providing a centralized platform where users can manage their entire project workflow, from client onboarding to project completion and payment tracking.

The platform will also introduce two distinctive features:

- **ScopeGuard:** A structured project change-request management system.
- **AI-Powered Dynamic Form Generator:** An MCP-based integration that allows compatible AI assistants to interact with Syncora and generate customized client onboarding forms and project requirement surveys.

## 1.2 Product Vision

To simplify project operations by bringing client management, project tracking, financial management, and AI-assisted workflows together in one platform.

## 1.3 Main Objectives

1. Centralize client and project information.
2. Improve project and task organization.
3. Help freelancers monitor deadlines and project progress.
4. Provide a transparent process for managing additional project requirements.
5. Simplify invoice and payment tracking.
6. Provide useful analytics through dashboards and charts.
7. Reduce repetitive form creation through AI-assisted form generation.

---

# 2. Problem Statement

Freelancers and small development agencies commonly experience the following problems:

- Client information is scattered across different platforms.
- Managing multiple projects and deadlines becomes complicated.
- Tasks are difficult to track without a centralized system.
- Additional client requirements can create confusion about project costs and delivery dates.
- Invoice and payment records are difficult to maintain manually.
- Project documents and deliverables are not organized properly.
- There is no single dashboard to monitor overall business activity.

Syncora will address these problems through a unified project management environment.

---

# 3. Target Audience

## 3.1 Primary Users

**Freelancers**
- Manage multiple clients.
- Create and monitor projects.
- Assign and track tasks.
- Generate invoices.
- Manage project change requests.

**Software Developers**
- Organize development tasks.
- Track milestones and deadlines.
- Upload project files.
- Monitor project progress.

**Small Agencies**
- Manage multiple clients and projects.
- Organize team members and responsibilities.
- Monitor financial performance.

## 3.2 Secondary Users

**Clients**
- View their assigned projects.
- Monitor project progress.
- Access shared project documents.
- Submit change requests.
- Approve or reject proposed changes.

**Administrators**
- Manage platform users.
- Monitor system activity.
- View overall platform statistics.

---

# 4. User Roles and Permissions

Syncora will support three primary roles.

| Functionality | Admin | Freelancer | Client |
|---|---|---|---|
| Login and logout | Yes | Yes | Yes |
| Manage own profile | Yes | Yes | Yes |
| Manage users | Yes | No | No |
| Manage clients | No | Yes | No |
| Manage leads | No | Yes | No |
| Create projects | No | Yes | No |
| View assigned projects | No | Yes | Yes |
| Manage project tasks | No | Yes | No |
| View project progress | No | Yes | Yes |
| Submit change requests | No | No | Yes |
| Estimate change requests | No | Yes | No |
| Approve/reject change requests | No | No | Yes |
| Manage invoices and payments | No | Yes | View own invoices |
| Upload project files | No | Yes | Optional, if permitted |
| View platform analytics | Yes | Own business analytics | No |

**Permission rule:** Users must only access records they are authorized to view or modify. Administrators have platform-level management permissions, while freelancers and clients have restricted access to their own data.

---

# 5. Functional Requirements

## 5.1 Authentication and User Management

**Description:** Users can register, log in, log out, and manage their profiles.

**Requirements:**
- User registration with name, email, and password.
- Secure login and logout.
- Password hashing using PHP `password_hash()`.
- Password verification using `password_verify()`.
- Session-based authentication.
- Role-based access control.
- Profile information editing.
- Password change functionality.
- Protected pages for authenticated users.

**Acceptance Criteria:**
- Users cannot log in with incorrect credentials.
- Passwords must never be stored as plain text.
- Unauthenticated users cannot access protected pages.
- Users cannot access another user's profile through URL manipulation.

## 5.2 Client Management

**Description:** Freelancers can maintain client information in one place.

**Requirements:**
- Add new clients.
- View client details.
- Update client information.
- Delete clients when permitted and safe.
- Search clients by name or email.
- View projects associated with each client.
- Link a client profile to a client login account.

**Acceptance Criteria:**
- A freelancer can manage only their own clients.
- Client information must be stored in MySQL.
- Search results must match the entered search term.

## 5.3 Lead Management

**Description:** Freelancers can organize potential clients before converting them into actual clients.

**Lead Pipeline:**

New → Contacted → Discussion → Proposal Sent → Converted / Rejected

**Requirements:**
- Create and update leads.
- Track lead status.
- Search and filter leads.
- Convert a lead into a client.
- Prevent accidental duplicate client creation during conversion.

**Acceptance Criteria:**
- A converted lead creates or links to a client record.
- Lead status must update correctly.
- Lead records must remain associated with their responsible freelancer.

## 5.4 Project Management

**Description:** Freelancers can create and manage projects for their clients.

**Requirements:**
- Create new projects.
- Select an existing client.
- Add project title and description.
- Set project budget.
- Set start date and deadline.
- Update project status.
- View individual project details.
- Track project progress.
- Organize tasks, milestones, files, invoices, and change requests inside a project workspace.

**Project Statuses:**
- Planning
- In Progress
- Review
- Completed

**Acceptance Criteria:**
- Every project must belong to a valid client and freelancer.
- Project information must be stored in MySQL.
- Clients can only view their assigned projects.
- Project progress must reflect actual task or milestone completion.

## 5.5 Task Management

**Description:** Freelancers can divide projects into smaller tasks and monitor their completion.

**Requirements:**
- Create tasks under a project.
- Assign tasks to authorized users.
- Set task descriptions.
- Set priority levels.
- Set due dates.
- Update task statuses.
- Search and filter tasks.

**Task Statuses:**
- To Do
- In Progress
- Completed

**Priority Levels:**
- Low
- Medium
- High

**Acceptance Criteria:**
- Every task must belong to a valid project.
- Only authorized users can update tasks.
- Task completion must update project progress calculations.

## 5.6 Milestone Management

**Description:** Milestones represent important stages of a project.

**Requirements:**
- Create milestones.
- Add milestone descriptions.
- Set target completion dates.
- Update milestone statuses.
- View milestones inside the project workspace.

**Acceptance Criteria:**
- Every milestone must belong to a project.
- Milestone completion status must be reflected correctly.
- Overdue milestones should be identifiable.

## 5.7 ScopeGuard — Project Change Management

**Description:** ScopeGuard is Syncora's signature feature. It provides a structured way for clients to request changes after a project has already started.

**Workflow:**

1. Client opens an assigned project.
2. Client submits a change request.
3. Freelancer reviews the request.
4. Freelancer estimates additional cost and time.
5. Freelancer provides an explanation.
6. Client reviews the proposed changes.
7. Client approves or rejects the proposal.
8. If approved, the project budget and deadline are updated.

**Requirements:**
- Clients can submit change requests.
- Requests must include a title and description.
- Freelancers can review requests.
- Freelancers can estimate additional cost.
- Freelancers can estimate additional time.
- Clients can approve or reject estimates.
- Request history must be maintained.
- Approved changes must update project information.
- Rejected requests must not change project budget or deadline.

**Request Statuses:**
- Pending
- Estimated
- Approved
- Rejected

**Acceptance Criteria:**
- Only the authorized client can approve or reject a request.
- A freelancer cannot approve a request on behalf of a client.
- Project budget and deadline must only change after approval.
- Approval and project updates must happen atomically using a MySQL transaction.
- Every important action must be recorded in request history.

## 5.8 Invoice and Payment Management

**Description:** Freelancers can create invoices and track client payments.

**Requirements:**
- Generate invoices for projects.
- Add invoice line items.
- Calculate invoice totals.
- Set issue and due dates.
- Record full or partial payments.
- View payment history.
- Calculate outstanding balances.
- Track invoice payment status.

**Invoice Statuses:**
- Unpaid
- Partially Paid
- Paid
- Overdue

**Acceptance Criteria:**
- Invoice totals must be calculated correctly.
- Payment amounts must not exceed the outstanding balance.
- Partial payments must update the outstanding balance.
- An invoice must become Paid when its full amount has been received.
- Overdue status must be calculated based on the due date and outstanding balance.

**Note:** The initial version will record payments manually. Online payment gateway integration is outside the MVP scope.

## 5.9 Project File Management

**Description:** Users can organize project documents and deliverables.

**Requirements:**
- Upload project files.
- View uploaded files.
- Download authorized files.
- Delete files when permitted.
- Validate file extensions and MIME types.
- Set maximum file size.
- Generate randomized stored filenames.

**Acceptance Criteria:**
- Executable files must not be accepted.
- Files must be associated with the correct project.
- Unauthorized users must not access project files.
- File metadata must be stored in MySQL.

## 5.10 Dashboard and Analytics

**Description:** Syncora provides dashboards based on user roles.

**Freelancer Dashboard:**
- Total clients.
- Total active projects.
- Completed projects.
- Pending tasks.
- Overdue tasks.
- Total revenue.
- Outstanding payments.
- Pending ScopeGuard requests.

**Admin Dashboard:**
- Total users.
- Total freelancers.
- Total clients.
- Total projects.
- Platform activity.

**Charts:**
- Project status distribution.
- Monthly revenue.
- Task completion statistics.
- ScopeGuard request statistics.

**Acceptance Criteria:**
- Dashboard statistics must come from actual database records.
- Charts must display relevant information.
- Users must only see statistics they are authorized to access.

## 5.11 Search, Filtering, and Pagination

**Description:** Users can find records efficiently.

**Requirements:**
- Search clients by name or email.
- Filter projects by status.
- Filter tasks by priority and status.
- Filter invoices by payment status.
- Filter ScopeGuard requests by status.
- Implement server-side pagination.
- Display 10 records per page by default.

**Acceptance Criteria:**
- Search and filters must work with database records.
- Pagination must return the correct records.
- Search and filter conditions must be preserved while navigating pages.

## 5.12 Reports and Export

**Description:** Freelancers can export relevant business information.

**Requirements:**
- Generate project reports.
- Generate financial reports.
- Export records to CSV.
- Generate PDF reports.
- Include relevant dates, project details, and financial summaries.

**Acceptance Criteria:**
- Exported information must match database records.
- Users must only export information they are authorized to access.

## 5.13 MCP-Powered Dynamic Form Generator

**Description:** This feature connects Syncora with compatible AI assistants through the Model Context Protocol (MCP).

It allows users to describe the information they want to collect and generate custom forms for client onboarding or project requirements.

**Example user instruction:**

"Create a project requirement form for a website development client. Ask about the business name, target audience, preferred colors, required pages, budget, and deadline."

**Requirements:**
- Provide MCP tools for approved form-related operations.
- Allow compatible AI assistants to request form creation.
- Store form templates in MySQL.
- Support predefined field types such as text, email, number, dropdown, checkbox, and textarea.
- Allow generated forms to be reviewed before publishing.
- Allow clients to submit responses.
- Store form submissions in MySQL.
- Validate form definitions and submitted answers.
- Enforce freelancer and client permissions.

**Acceptance Criteria:**
- Generated forms must contain valid field definitions.
- Invalid form structures must be rejected.
- Only authorized users can create or manage their forms.
- Client submissions must be stored correctly.
- The MCP server must not bypass Syncora's authentication and authorization rules.

---

# 6. Non-Functional Requirements

## 6.1 Security
- Use password hashing.
- Use PDO prepared statements.
- Implement session-based authentication.
- Implement role-based authorization.
- Validate and sanitize user input.
- Protect state-changing forms with CSRF tokens.
- Restrict file uploads.
- Avoid exposing database errors and credentials.

## 6.2 Performance
- Use database indexes for frequently searched fields.
- Use pagination for large records.
- Avoid unnecessary database queries.
- Load dashboard statistics efficiently.

## 6.3 Usability
- Provide a clean and understandable interface.
- Use consistent navigation.
- Display friendly error and success messages.
- Provide loading indicators for Fetch API actions.
- Keep forms simple and easy to understand.

## 6.4 Responsiveness
- Support desktop, tablet, and mobile screens.
- Use Bootstrap responsive layouts.
- Ensure tables and forms remain usable on smaller screens.

## 6.5 Maintainability
- Follow PHP OOP principles.
- Separate database, business logic, controllers, and views.
- Use reusable components.
- Maintain clear folder organization.
- Use Git for version control.
- Maintain an `AI_LOG.md` documenting AI-assisted development.

---

# 7. Technical Architecture

## 7.1 Technology Stack

| Technology | Responsibility |
|---|---|
| HTML5 | Page structure |
| CSS3 | Custom styling |
| Bootstrap | Responsive UI |
| JavaScript | Client-side interaction |
| Fetch API | Asynchronous requests |
| PHP OOP | Backend business logic |
| MySQL | Data storage |
| PDO | Database communication |
| Chart.js | Data visualization |
| Composer | Dependency management |
| MCP | AI assistant integration |

## 7.2 Application Flow

```text
User
  |
  v
Frontend (HTML/CSS/Bootstrap)
  |
  v
JavaScript + Fetch API
  |
  v
PHP Controllers
  |
  v
PHP OOP Models / Services
  |
  v
PDO Database Connection
  |
  v
MySQL Database
```

The MCP server will provide a separate, controlled integration path to approved Syncora services.

## 7.3 Database Entities

The planned database includes:

1. users
2. clients
3. leads
4. projects
5. tasks
6. milestones
7. scope_requests
8. scope_request_history
9. invoices
10. invoice_items
11. payments
12. project_files
13. activity_logs
14. form_templates
15. form_submissions

---

# 8. User Interface Requirements

The application will contain the following main pages:

| Page | Purpose |
|---|---|
| Home | Introduce Syncora |
| Signup | Register a new account |
| Login | Authenticate users |
| Dashboard | Display role-specific information |
| Profile | Edit profile and change password |
| Clients | Manage client information |
| Leads | Manage potential clients |
| Projects | View and manage projects |
| Project Details | View project workspace |
| Tasks | Manage project tasks |
| Milestones | Track project milestones |
| ScopeGuard | Submit and review change requests |
| Invoices | Manage invoices and payments |
| Files | Access project documents |
| Reports | Export business reports |
| Admin | Manage users and platform activity |
| 404 | Display a friendly not-found page |

---

# 9. API Requirements

Syncora will include a small JSON API for asynchronous frontend operations.

Example endpoints:

| Endpoint | Method | Purpose |
|---|---|---|
| `/api/clients` | GET | Retrieve clients |
| `/api/clients` | POST | Create a client |
| `/api/projects` | GET | Retrieve projects |
| `/api/tasks` | GET | Retrieve tasks |
| `/api/tasks` | POST | Create a task |
| `/api/tasks/{id}` | PATCH | Update a task |
| `/api/tasks/{id}` | DELETE | Delete a task |
| `/api/scope-requests` | POST | Submit a change request |

All endpoints must validate authentication, authorization, input, and request methods. Responses will use JSON with appropriate HTTP status codes.

---

# 10. Project Scope

## 10.1 Minimum Viable Product (MVP)

The first working version will prioritize:

- Authentication and role management.
- Profile management.
- Client and lead management.
- Project management.
- Task and milestone management.
- ScopeGuard workflow.
- Invoice and payment tracking.
- Search, filtering, and pagination.
- Fetch API integration.
- File uploads.
- Admin and freelancer dashboards.
- Basic charts.

## 10.2 Advanced Features

The following features will provide additional functionality:

1. Secure project file management.
2. Admin dashboard and platform statistics.
3. Interactive analytics using Chart.js.
4. PDF and CSV report exports.
5. MCP-powered Dynamic Form Generator.

## 10.3 Out of Scope

The following are not planned for the initial version:

- Online payment gateway integration.
- Native Android or iOS applications.
- Real-time video meetings.
- Full real-time chat system.
- Complex enterprise resource planning.
- Automated AI project planning.
- Multi-organization subscription billing.

These features may be considered in future versions.

---

# 11. Development Timeline

The project will be developed over approximately 30 days.

| Week | Development Activities |
|---|---|
| Week 1 | Requirements, UI planning, database design, project setup, authentication, roles |
| Week 2 | Client management, leads, projects, tasks, milestones, Fetch API |
| Week 3 | ScopeGuard, invoices, payments, file management, client portal |
| Week 4 | Dashboards, charts, search, pagination, reports, security testing, documentation, MCP integration if time permits |

Development will follow an iterative approach. Each major feature will be implemented, tested, and committed to Git before moving to the next feature.

---

# 12. Testing and Acceptance

The following areas must be tested before the final release:

- Signup and login validation.
- Password hashing and verification.
- Session and role-based permissions.
- Client and project CRUD operations.
- Task assignment and status updates.
- Project progress calculations.
- ScopeGuard approval and rejection.
- Invoice calculations and partial payments.
- File upload restrictions.
- Search and filtering.
- Pagination.
- Fetch API loading and error handling.
- Dashboard statistics.
- Responsive layouts.
- Unauthorized access attempts.
- MCP tool permissions and form generation.

A feature will be considered complete only when its main functionality works, its database operations are correct, and its authorization rules have been tested.

---

# 13. Risks and Limitations

| Risk | Mitigation |
|---|---|
| Limited development time | Prioritize MVP features |
| Database relationship errors | Finalize ER diagram before implementation |
| Security vulnerabilities | Use prepared statements, validation, sessions, and authorization |
| Complex ScopeGuard workflow | Implement and test each approval stage separately |
| MCP integration complexity | Develop after core application functionality |
| Incorrect financial calculations | Validate totals and use database transactions |
| File upload vulnerabilities | Validate MIME types, extensions, size, and storage permissions |

---

# 14. Project Success Criteria

Syncora will be considered successful when:

1. Users can register, log in, and access role-specific dashboards.
2. Freelancers can manage clients, leads, projects, and tasks.
3. Clients can view their assigned projects.
4. ScopeGuard can complete the full change-request approval workflow.
5. Invoices and partial payments can be tracked accurately.
6. Project documents can be uploaded and accessed securely.
7. Search, filtering, pagination, and Fetch API actions work correctly.
8. Dashboards display real database information.
9. The application works on desktop and mobile devices.
10. Technical documentation and setup instructions allow another developer to run the application.

---

# 15. Conclusion

Syncora aims to provide a practical and centralized solution for managing client relationships and project operations. By combining project tracking, task management, financial records, structured change requests, file management, analytics, and AI-assisted form generation, the application addresses common challenges faced by freelancers and small development teams.

The project will demonstrate practical implementation of PHP Object-Oriented Programming, MySQL database design, frontend development, asynchronous communication, secure application development, and MCP integration.

Syncora is intended to be both a functional academic project and a portfolio-ready web application.