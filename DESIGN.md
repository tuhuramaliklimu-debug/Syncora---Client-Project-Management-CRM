# Syncora — UI/UX Design System

## 1. Design Overview

**Product:** Syncora — Client & Project Management CRM

**Design Style:** Modern, Minimal, Professional, Soft Pastel

Syncora is designed for freelancers, developers, and small agencies who need a simple but powerful platform to manage clients, projects, tasks, deadlines, and payments.

The interface should feel professional without looking too corporate. Soft pastel colors, clean layouts, rounded cards, clear typography, and consistent spacing will make the application comfortable and easy to use.

### Design Goals

- Create a clean and professional dashboard.
- Make project information easy to understand.
- Keep navigation simple and predictable.
- Use consistent colors and components.
- Provide a responsive experience on desktop, tablet, and mobile.
- Make important actions easy to find.

---

## 2. Color Palette

Syncora uses six main colors.

| Color | Hex Code | Purpose |
|---|---|---|
| Soft Yellow | `#FFF2B2` | Highlights and warm accents |
| Soft Blue | `#ABC6E7` | Secondary backgrounds and information |
| Peach | `#FFE0BA` | Cards, notifications, and warm highlights |
| Cream | `#FFF7D6` | Main page backgrounds and surfaces |
| Blue | `#7FABD6` | Primary buttons, links, and active navigation |
| Green | `#47B881` | Success, completed tasks, and positive indicators |

### Color Preview

<escape>
</escape>

- `#FFF2B2` — Soft Yellow
- `#ABC6E7` — Soft Blue
- `#FFE0BA` — Peach
- `#FFF7D6` — Cream
- `#7FABD6` — Primary Blue
- `#47B881` — Success Green

### Recommended Color Usage

| UI Element | Color |
|---|---|
| Main page background | `#FFF7D6` |
| Primary button | `#7FABD6` |
| Secondary button | `#ABC6E7` |
| Highlight card | `#FFF2B2` |
| Warm information card | `#FFE0BA` |
| Completed status | `#47B881` |
| Active navigation | `#7FABD6` |

**Important:** Use dark navy or charcoal text on pastel backgrounds for readability. Do not use the pastel colors for long paragraphs or small text.

---

## 3. Typography

The typography should be simple, modern, and readable.

**Recommended font:** Inter

Alternative: Poppins

| Element | Recommended Style |
|---|---|
| Main heading | 28–32px, bold |
| Section heading | 20–24px, semibold |
| Card heading | 16–18px, semibold |
| Body text | 14–16px, regular |
| Labels | 13–14px, medium |
| Small metadata | 12px, regular |

Use consistent font weights and avoid unnecessary decorative fonts.

---

## 4. Layout System

Syncora will use a dashboard-based layout.

### Desktop Layout

The desktop interface will contain:

1. Left sidebar for navigation.
2. Top navigation bar for search, notifications, and profile.
3. Main content area for dashboards and application pages.
4. Cards and tables for displaying information.

### Suggested Layout

```text
---------------------------------------------------------
| Sidebar       | Topbar: Search | Notifications | User |
|               |---------------------------------------|
| Dashboard     |                                       |
| Clients       |  Welcome back!                        |
| Leads         |                                       |
| Projects      |  [Clients] [Projects] [Revenue]       |
| Tasks         |                                       |
| Milestones    |  Project Overview                     |
| ScopeGuard    |  [Project Progress Chart]             |
| Invoices      |                                       |
| Files         |  Recent Projects                      |
| Reports       |  [Project Table]                      |
| Settings      |                                       |
---------------------------------------------------------
```

### Sidebar

The sidebar should contain:

- Syncora logo and name.
- Dashboard.
- Clients.
- Leads.
- Projects.
- Tasks.
- Milestones.
- ScopeGuard.
- Invoices.
- Files.
- Reports.
- Settings.
- Logout.

Navigation items should have simple icons and clear labels.

The visible navigation should change according to the logged-in user's role.

---

## 5. Dashboard Design

The dashboard is the main workspace after login.

### Freelancer Dashboard

The freelancer dashboard should show:

- Total clients.
- Active projects.
- Completed projects.
- Pending tasks.
- Total revenue.
- Outstanding invoices.

### Dashboard Components

**Statistics Cards**

Use different pastel backgrounds to distinguish important metrics.

Example:

| Card | Background |
|---|---|
| Total Clients | `#FFF2B2` |
| Active Projects | `#ABC6E7` |
| Pending Tasks | `#FFE0BA` |
| Revenue | `#FFF7D6` |
| Completed Projects | `#47B881` |

**Charts**

Use Chart.js for:

- Monthly revenue.
- Project status distribution.
- Task completion.
- ScopeGuard request statistics.

Charts should have clear titles, readable labels, and simple legends.

---

## 6. Component Design

### 6.1 Buttons

**Primary Button**
- Background: `#7FABD6`
- Text: Dark navy or white, depending on contrast
- Rounded corners
- Hover: Slightly darker blue

**Secondary Button**
- Background: `#ABC6E7`
- Text: Dark navy

**Success Button**
- Background: `#47B881`
- Text: Dark navy or white, depending on contrast

**Danger Button**
- Use a separate accessible red tone for destructive actions.

Examples:
- Add Client
- Create Project
- Save Changes
- Approve Request
- Reject Request

### 6.2 Cards

Cards should use:
- White or `#FFF7D6` backgrounds.
- 12–16px border radius.
- Subtle shadows.
- Consistent internal padding.
- Clear headings and supporting information.

### 6.3 Forms

Forms should have:
- Labels above input fields.
- Rounded input borders.
- Clear focus indicators.
- Helpful validation messages.
- Consistent spacing.
- Clearly visible required fields.

### 6.4 Tables

Tables should display:
- Clear column headings.
- Alternating or subtle row backgrounds.
- Status badges.
- Search and filter controls.
- Pagination controls.
- Responsive horizontal scrolling where necessary.

### 6.5 Status Badges

| Status | Visual Treatment |
|---|---|
| Completed | Green |
| In Progress | Blue |
| Pending | Yellow |
| Under Review | Soft Blue |
| Rejected | Light Red |
| Overdue | Light Red |

Use both text and color to communicate status. Never rely on color alone.

---

## 7. Signature Feature Design — ScopeGuard

ScopeGuard should have a distinct and recognizable interface.

### Change Request Card

Each request card should show:

- Request title.
- Client name.
- Project name.
- Request description.
- Requested date.
- Current status.
- Estimated additional cost.
- Estimated additional days.
- Freelancer's explanation.

### Client Decision Interface

The client should see:

**Change Request Estimate**

- Original project budget.
- Additional estimated cost.
- Updated estimated budget.
- Original deadline.
- Additional estimated days.
- Proposed deadline.

Actions:
- Approve Estimate.
- Reject Estimate.

The interface should clearly explain that the project budget and deadline change only after client approval.

Use a soft blue background for estimate details and green for approval actions.

---

## 8. Responsive Design

Syncora must work on desktop, tablet, and mobile devices.

### Desktop
- Fixed sidebar.
- Full dashboard grid.
- Multi-column statistics cards.
- Full data tables.

### Tablet
- Collapsible sidebar.
- Two-column card layout.
- Simplified charts.

### Mobile
- Compact navigation or off-canvas sidebar.
- Single-column cards.
- Stacked forms.
- Scrollable tables.
- Touch-friendly buttons.
- Simplified dashboard layout.

Use Bootstrap's responsive grid and CSS media queries.

---

## 9. Interaction and Micro-Animations

Keep animations subtle and purposeful.

Examples:

- Buttons slightly change color on hover.
- Cards gently elevate on hover.
- Sidebar items highlight when active.
- Loading spinner appears during Fetch requests.
- Success messages appear after successful actions.
- Confirmation dialogs appear before destructive operations.

Avoid excessive animation that makes the interface distracting.

---

## 10. Icon System

Use a consistent icon library such as Bootstrap Icons.

Suggested icons:

| Module | Icon |
|---|---|
| Dashboard | House / Grid |
| Clients | People |
| Projects | Folder |
| Tasks | Check Circle |
| Milestones | Flag |
| ScopeGuard | Shield |
| Invoices | Receipt |
| Files | File |
| Reports | Bar Chart |
| Settings | Gear |
| Notifications | Bell |
| Profile | Person Circle |

Use the same icon style throughout the application.

---

## 11. Accessibility and Usability

- Maintain readable text contrast.
- Use visible keyboard focus states.
- Provide labels for every form input.
- Make buttons large enough for touch interaction.
- Add meaningful alternative text to images.
- Show clear error and success messages.
- Do not communicate status through color alone.
- Ensure navigation works with a keyboard.

---

## 12. Design Tokens

Use CSS variables to maintain consistency.

```css
:root {
    --color-yellow: #FFF2B2;
    --color-soft-blue: #ABC6E7;
    --color-peach: #FFE0BA;
    --color-cream: #FFF7D6;
    --color-primary: #7FABD6;
    --color-success: #47B881;

    --color-text: #263445;
    --color-muted: #687586;
    --color-white: #FFFFFF;
    --color-border: #E6E9EF;
    --color-danger: #D9534F;

    --radius-sm: 8px;
    --radius-md: 12px;
    --radius-lg: 16px;

    --shadow-card: 0 4px 16px rgba(38, 52, 69, 0.06);
}
```

### Example Usage

```css
body {
    background: var(--color-cream);
    color: var(--color-text);
    font-family: 'Inter', sans-serif;
}

.primary-btn {
    background: var(--color-primary);
    color: var(--color-text);
    border: none;
    border-radius: var(--radius-md);
    padding: 10px 18px;
    transition: 0.2s ease;
}

.primary-btn:hover {
    filter: brightness(0.94);
}

.card {
    background: var(--color-white);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-card);
    padding: 20px;
}
```

---

## 13. Final Design Direction

Syncora should have a consistent visual identity built around:

- Soft pastel colors.
- Clean dashboard layouts.
- Simple navigation.
- Rounded cards and buttons.
- Professional typography.
- Clear project status indicators.
- Responsive components.
- Minimal and meaningful animations.

The goal is to make Syncora feel like a polished project workspace rather than a generic CRUD application.

**Design principle:** Simple enough to use every day, professional enough for real freelance work.

**Document status:** Proposed UI/UX design system. Update it as the actual interface develops.