# USM Agapay — Vibecoding Prompt Guide

### For Antigravity IDE + Codex CLI

**Stack:** Laravel 12 · PHP 8.4 · Vue 3 · Microsoft SQL Server · MinIO · Laravel Reverb

---

> **How to use this guide**
> Each section is a self-contained prompt you paste into Codex CLI or Antigravity's AI panel.
> Run them **in order** — later prompts build on earlier scaffolding.
> Prompts marked 🔁 can be re-run or iterated independently.

---

## PHASE 0 — Project Scaffolding

### Prompt 0.1 — Initialize Laravel Backend

```
Scaffold a new Laravel 12 project named "usm-agapay-backend" with PHP 8.4.

This is the backend repo in a split-repository architecture. The three repos sit side-by-side:
  Projects/
  ├── usm-agapay-backend/     ← this repo
  ├── usm-agapay-frontend/
  └── usm-agapay-deploy/      (Docker Compose orchestration — separate repo)

Install and configure the following packages:
- laravel/sanctum (API token authentication)
- socialite (Google OAuth)
- laravel/reverb (WebSocket server)
- league/flysystem-aws-s3-v3 (MinIO/S3 file storage)
- predis/predis

Set up the .env file with placeholders for:
- APP_NAME=USM Agapay
- DB_CONNECTION=sqlsrv (Microsoft SQL Server)
- GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_REDIRECT_URI
- MINIO_ENDPOINT, MINIO_KEY, MINIO_SECRET, MINIO_BUCKET
- REVERB_APP_ID, REVERB_APP_KEY, REVERB_APP_SECRET

Use a modular folder structure under app/Modules/ with subfolders for: Auth, User, Office, Service, Ticket, Assignment, Transfer, Discussion, Evaluation, Notification, ARTA, Audit, Report.

Apply REST API architecture. Configure CORS to allow the Vue frontend origin (http://agapay.localhost:8088 for local dev, https://agapay.usm.edu.ph for production). Generate the base AppServiceProvider and RouteServiceProvider to load module routes from each module folder.

The backend API is served via `php artisan serve --no-reload` inside Docker (not php-fpm). Use this command in the Dockerfile's CMD.

Add a root health-check route returning JSON:
  GET / → { "name": "USM Agapay", "service": "USM Agapay API", "status": "ok" }
```

---

### Prompt 0.2 — Initialize Vue 3 Frontend

```
Scaffold a new Vue 3 project named "usm-agapay-frontend" using Vite.

This is the frontend repo in a split-repository architecture:
  Projects/
  ├── usm-agapay-backend/
  ├── usm-agapay-frontend/    ← this repo
  └── usm-agapay-deploy/      (Docker Compose orchestration — separate repo)

Install and configure:
- vue-router 4
- pinia
- axios
- tailwindcss + @tailwindcss/forms + @tailwindcss/typography
- laravel-echo + pusher-js (for Laravel Reverb WebSocket)
- @vueuse/core

Create the following top-level folder structure:
src/
  modules/
    auth/
    client/
    staff/
    office-admin/
    system-admin/
    shared/
  router/
  stores/
  composables/
  layouts/
  components/

Create four layouts: GuestLayout.vue, ClientLayout.vue, StaffLayout.vue, AdminLayout.vue.
Each layout includes a sidebar, header with notification bell, and router-view slot.

Set up axios with a base URL from env variable VITE_API_URL (e.g. http://agapay-api.localhost:8088/api for local dev) and an interceptor that attaches the Sanctum Bearer token from the Pinia auth store on every request.

Configure Laravel Echo to connect to Laravel Reverb using env variables VITE_REVERB_APP_KEY and VITE_REVERB_HOST (e.g. agapay-ws.localhost for local dev, port 8088 via the reverse proxy).

The frontend is served via Nginx in production/Docker. Include a nginx.conf in the project root that handles Vue SPA routing (try_files $uri $uri/ /index.html).

For local development with hot-reload, developers can run `npm run dev` outside Docker at http://localhost:5173, pointing VITE_API_URL at the Docker-hosted backend.
```

---

## PHASE 1 — Authentication & Account Management

### Prompt 1.1 — Google OAuth Backend

```
In the Laravel usm-agapay-backend project, implement Google OAuth authentication in the Auth module.

Create the following:
1. GET /api/auth/google — redirects to Google OAuth consent screen
   Authorized redirect URI for local dev: http://agapay-api.localhost:8088/api/auth/google/callback
2. GET /api/auth/google/callback — handles callback, creates or updates user record, issues Sanctum token

User model fields: id, google_id (nullable), name, email, avatar, user_type (student | employee | external), status (active | warning | suspended | disabled), role (client | service_staff | office_admin | system_admin), email_verified_at, created_at, updated_at.

On first login: create the user with status=active and role=client by default.
On subsequent logins: update avatar and name from Google profile.

After successful OAuth, redirect to the frontend callback URL with token and user data as query params:
  http://agapay.localhost:8088/auth/callback?token=...&user=...

Also implement QA/demo login for local development:
3. POST /api/auth/qa-login — accepts { email } only (no password verification), finds the user by email, issues a Sanctum token. Protect with a middleware that checks APP_ENV != production and returns 403 in production. This powers the "QA Demo Access" dropdown on the login page.

Add a POST /api/auth/logout route that revokes the current Sanctum token.

Write an AccountStatusMiddleware that checks user status on every authenticated request and returns 403 with a descriptive message if status is suspended or disabled.
```

---

### Prompt 1.2 — Auth Store & Login Page (Vue)

```
In usm-agapay-frontend, implement authentication in src/modules/auth/.

1. Create useAuthStore (Pinia) with state: user, token, isAuthenticated. Actions: setAuth(user, token), logout(), fetchUser().
   - Persist token to localStorage.
   - On app mount, if token exists, call GET /api/user to rehydrate user state.

2. Create LoginPage.vue under src/modules/auth/views/:
   - Clean centered card layout using Tailwind.
   - USM Agapay logo/title at top.
   - "Continue with Google" button that redirects to GET /api/auth/google.
   - Show a loading state while redirecting.
   - "QA Demo Access" dropdown (visible only when VITE_APP_ENV != production):
     Shows four preset accounts from the seeded demo users:
       qa.client@usm.test      → Client
       qa.staff@usm.test       → Staff
       qa.office.admin@usm.test → Office Admin
       qa.system.admin@usm.test → System Admin
     On selection: call POST /api/auth/qa-login with { email }, receive token, call setAuth(), redirect to correct dashboard.

3. Create OAuthCallbackPage.vue (route: /auth/callback):
   - Reads token and user from query params on return from backend OAuth redirect.
   - Calls setAuth() then redirects to the correct dashboard based on role.

4. Add route guards in src/router/index.js:
   - requiresAuth meta: redirect to /login if not authenticated.
   - requiresRole meta: redirect to /unauthorized if role doesn't match.
   - Public routes: /login, /auth/callback.
```

---

## PHASE 2 — User, Office & Service Management

### Prompt 2.1 — User Management (Backend)

```
In the User module of usm-agapay-backend:

1. Create UserController with routes (all protected by auth:sanctum + role:system_admin):
   - GET /admin/users — paginated list with filters: role, status, user_type, search by name/email
   - GET /admin/users/{id} — user detail
   - PATCH /admin/users/{id}/role — update role (client | service_staff | office_admin | system_admin)
   - PATCH /admin/users/{id}/status — update status (active | warning | suspended | disabled)

2. Emit an audit log entry on every status or role change (action, user_id, changed_by, old_value, new_value, timestamp, ip).

3. Create UserResource to shape responses: id, name, email, avatar, role, status, user_type, created_at.
```

---

### Prompt 2.2 — Office Management (Backend)

```
In the Office module of usm-agapay-backend:

Create the offices table migration:
- id, name, code (unique), description, is_active (bool), created_at, updated_at

Create the office_schedules table:
- id, office_id (FK), day_of_week (0-6), open_time, close_time, is_closed (bool)

Create OfficeController with:
- GET /offices — public list of active offices
- POST /admin/offices — create office (system_admin only)
- PATCH /admin/offices/{id} — update office
- DELETE /admin/offices/{id} — soft delete / deactivate

Create OfficeScheduleController:
- GET /offices/{id}/schedules
- PUT /offices/{id}/schedules — upsert full week schedule (office_admin or system_admin only)

Create an OfficeAccessMiddleware that ensures office_admin users can only access endpoints for their own office_id.

Seed 8 default offices: Registrar, Accounting, Cashier, ICT, Library, Human Resource, Guidance, Student Affairs.
```

---

### Prompt 2.3 — Service Management (Backend)

```
In the Service module of usm-agapay-backend:

Create the services table migration:
- id, office_id (FK), name, description, priority_level (low | normal | high | urgent), arta_classification (simple | complex | highly_technical), evaluation_template_id (FK nullable), required_documents (JSON array of strings), is_active (bool), created_at, updated_at

Create ServiceController:
- GET /services — public paginated list, filterable by office_id, arta_classification, is_active
- GET /services/{id} — service detail with parent office
- POST /admin/services — create (system_admin or office_admin of that office)
- PATCH /admin/services/{id} — update
- PATCH /admin/services/{id}/toggle — activate/deactivate

Create ServiceResource: id, name, description, priority_level, arta_classification, required_documents, is_active, office (id, name, code), evaluation_template_id.

Seed example services: Transcript Request (Registrar, complex), Password Reset (ICT, simple), Library Clearance (Library, simple).
```

---

### Prompt 2.4 — Office & Service Management UI (Vue)

```
In usm-agapay-frontend, build the Office Admin portal modules under src/modules/office-admin/:

1. OfficeProfilePage.vue — display and edit own office name, description, active status.

2. OfficeSchedulePage.vue — weekly schedule editor. Show 7 rows (Mon–Sun). Each row: open time picker, close time picker, "Closed" toggle. Save calls PUT /offices/{id}/schedules.

3. ServiceListPage.vue — table of services for this office. Columns: Name, ARTA Class, Priority, Active. Action buttons: Edit, Toggle Active.

4. ServiceFormPage.vue (create/edit) — fields: Service Name, Description, Priority Level (select), ARTA Classification (select), Required Documents (tag input to add/remove items), Active toggle.

In src/modules/system-admin/, build:
5. AllOfficesPage.vue — paginated table of all offices. Actions: Create, Edit, Deactivate.
6. AllServicesPage.vue — paginated table with office filter. Actions: Create, Edit, Toggle.

Use a shared DataTable.vue component (sortable columns, search input, pagination).
```

---

## PHASE 3 — Ticket Lifecycle

### Prompt 3.1 — Ticket Database & Model (Backend)

```
In the Ticket module of usm-agapay-backend:

Create these migrations:

tickets table:
- id, ticket_number (unique, auto-generated: TKT-YYYYMMDD-XXXXX), client_id (FK users), service_id (FK), office_id (FK), subject, description, status (submitted | waiting_for_assignment | assigned | in_progress | pending_client_response | resolved | closed | cancelled_by_client | cancelled_by_office), priority, cancelled_reason, cancelled_by, resolved_at, closed_at, created_at, updated_at

ticket_activities table:
- id, ticket_id (FK), user_id (FK), event_type (created | assigned | commented | transferred | status_changed | resolved | cancelled | evaluation_submitted), description, metadata (JSON), created_at

Create the Ticket model with relationships: client (User), service (Service), office (Office), assignments, comments, attachments, transfers, activities, evaluation.

Create a TicketNumberService that generates unique sequential ticket numbers in the format TKT-YYYYMMDD-XXXXX.

Create an ActiveTicketCheck service: query if the authenticated user has any ticket with a non-closed, non-cancelled status. Return true/false.
```

---

### Prompt 3.2 — Ticket Creation & Single Active Ticket Rule (Backend)

```
In the Ticket module, implement ticket creation:

1. Create EvaluationCompletedMiddleware:
   - Before ticket creation, check if the user has a ticket in "resolved" status with no evaluation submitted.
   - If so, return 403 with message: "You have a pending evaluation. Please complete your evaluation before creating a new ticket."

2. Create SingleActiveTicketMiddleware:
   - Check if user has any ticket in: submitted, waiting_for_assignment, assigned, in_progress, pending_client_response, resolved statuses.
   - If so, return 409 with message: "You currently have an active ticket. Please wait for it to be resolved and complete the evaluation before creating a new one."

3. POST /tickets — protected by: auth:sanctum, account.status, evaluation.completed, single.active.ticket middlewares.
   Request body: service_id, subject, description, required_documents (array of file uploads).
   Actions:
   - Validate service exists and is active
   - Create ticket with status=submitted, auto-assign office_id from service
   - Store file attachments to MinIO under tickets/{ticket_id}/
   - Log activity: created
   - Dispatch TicketCreatedNotification to client
   - Set status to waiting_for_assignment immediately after creation

4. Return TicketResource with full ticket detail.
```

---

### Prompt 3.3 — Ticket Lifecycle Status Transitions (Backend)

```
In the Ticket module, implement status management:

Create a TicketStatusService with a transition map:
- submitted → waiting_for_assignment (system, on creation)
- waiting_for_assignment → assigned (office_admin, on assignment)
- assigned → in_progress (service_staff, when they begin processing)
- in_progress → pending_client_response (service_staff, when awaiting client action)
- pending_client_response → in_progress (service_staff or client comment)
- in_progress → resolved (service_staff)
- resolved → closed (system, after evaluation submitted)

Reject any transition not in the map with 422 "Invalid status transition."

Create these endpoints:
- PATCH /tickets/{id}/status — transitions status (validates allowed actor per role)
- POST /tickets/{id}/resolve — service_staff resolves ticket, sets resolved_at, triggers evaluation_pending state
- POST /tickets/{id}/cancel — client cancels own ticket (status = cancelled_by_client)

Every status change must: log a ticket_activity record, fire a real-time TicketStatusChanged event on channel "ticket.{id}", and dispatch a notification to the client.
```

---

### Prompt 3.4 — Ticket Create Flow UI (Vue)

```
In src/modules/client/ in usm-agapay-frontend, build the 4-step ticket creation wizard:

Step 1 — Select Service:
- Search input to filter services by name
- Group services by office in a visual list
- Show: service name, ARTA classification badge (Simple=green, Complex=yellow, Highly Technical=red), description

Step 2 — Enter Details:
- Subject field (required, max 150 chars)
- Description textarea (required, max 2000 chars)
- Show "Required Documents" list from the selected service

Step 3 — Attach Files:
- Drag-and-drop upload zone for PDF, DOCX, XLSX, PNG, JPG, JPEG
- Max 10 MB per file, show file size and type validation inline
- Thumbnail/icon preview per uploaded file, removable

Step 4 — Review & Submit:
- Summary of service, subject, description, attached files
- Submit button (disabled if an active ticket already exists — show inline notice)
- On submit: POST /tickets with FormData, show loading spinner, on success redirect to /my-tickets/{id}

Use a shared StepWizard.vue component with step indicators.
Disable the entire form and show a blocking notice if the user has an active ticket.
```

---

### Prompt 3.5 — My Tickets & Ticket Detail (Vue)

```
In src/modules/client/, build:

1. MyTicketsPage.vue:
   - Table/card list of all user's tickets
   - Columns: Ticket #, Service, Office, Status (colored badge), Created, Last Updated
   - Filter tabs: All | Active | Resolved | Closed | Cancelled
   - Click row → navigate to /my-tickets/{id}

2. TicketDetailPage.vue:
   - Header: Ticket number, status badge, service name, office name
   - Info grid: Submitted date, Assigned staff (if any), Due date (ARTA), Last updated
   - Timeline/Activity Feed: chronological list of all ticket_activities with icons per event type
   - Discussion panel (see Prompt 5.1)
   - Cancel button (only if status is in cancellable states) with confirmation modal
   - Evaluation prompt banner when status = resolved (links to evaluation form)
```

---

## PHASE 4 — Assignment & Transfer

### Prompt 4.1 — Assignment System (Backend)

```
In the Assignment module of usm-agapay-backend:

Create ticket_assignments table:
- id, ticket_id (FK), staff_id (FK users), assigned_by (FK users), assigned_at, reassigned_at nullable

Create AssignmentController:
- POST /office/tickets/{id}/assign — office_admin assigns ticket to a staff member
  - Set ticket status: waiting_for_assignment → assigned
  - Create assignment record
  - Log audit: assigned
  - Notify staff: "You have been assigned ticket #TKT-..."
  - Notify client: "Your ticket has been assigned to a staff member"

- PATCH /office/tickets/{id}/reassign — office_admin reassigns to different staff
  - Update assignment record (set reassigned_at)
  - Log activity and audit
  - Notify new staff and client

- GET /office/tickets — paginated list of all tickets for the office admin's office
  Filterable by: status, assigned_staff_id, arta_status (on_track | warning | breach)

- GET /staff/tickets — tickets assigned to the authenticated service_staff member

Protect all endpoints: auth:sanctum + office.access middleware.
```

---

### Prompt 4.2 — Transfer System (Backend)

```
In the Transfer module of usm-agapay-backend:

Create ticket_transfers table:
- id, ticket_id (FK), origin_service_id, origin_office_id, destination_service_id, destination_office_id, transferred_by (FK users), transfer_reason, transferred_at

Create TransferController:
- POST /office/tickets/{id}/transfer — office_admin only
  Request body: destination_service_id, transfer_reason
  Validations:
  - destination service must be active
  - destination service must be different from current service
  Actions:
  - Derive destination_office_id from destination service
  - Update ticket: service_id, office_id, status → waiting_for_assignment
  - Create transfer record
  - Log ticket_activity: transferred
  - Log audit event
  - Notify client: "Your ticket has been transferred to [Office Name] — [Service Name]"

- GET /tickets/{id}/transfers — full transfer history for a ticket (accessible by client, staff, office_admin, system_admin)
```

---

### Prompt 4.3 — Assignment & Transfer UI (Vue)

```
In src/modules/office-admin/, build:

1. OfficeTicketQueuePage.vue:
   - Kanban-style columns OR tabbed table view (toggle-able) for ticket statuses: Waiting, Assigned, In Progress, Pending Response, Resolved
   - Each ticket card shows: ticket number, client name, service, priority badge, ARTA countdown timer (days/hours remaining, colored red if < 20% time left)
   - "Assign" button on Waiting tickets → opens AssignModal.vue
   - "Reassign" button on Assigned/In Progress tickets
   - "Transfer" button → opens TransferModal.vue

2. AssignModal.vue:
   - Dropdown of active staff members in the office
   - Shows each staff's current active ticket count
   - Confirm button calls POST /office/tickets/{id}/assign

3. TransferModal.vue:
   - Searchable service dropdown (all active services, grouped by office)
   - Transfer reason textarea (required)
   - Preview: shows destination office name derived from selected service
   - Confirm calls POST /office/tickets/{id}/transfer
```

---

## PHASE 5 — Discussion, Tracking & Cancellation

### Prompt 5.1 — Discussion System (Backend)

```
In the Discussion module:

Create ticket_comments table:
- id, ticket_id (FK), user_id (FK), body (text), created_at, updated_at

Create ticket_attachments table:
- id, ticket_id (FK), comment_id (FK nullable), user_id (FK), filename, original_name, mime_type, size_bytes, storage_path, created_at

Create DiscussionController:
- GET /tickets/{id}/comments — paginated chronological comments with attachments
  Accessible by: client (own ticket), assigned staff, office_admin, system_admin

- POST /tickets/{id}/comments — post a new comment
  - Allowed: client (own ticket), assigned staff
  - Accepts text body + optional file attachments (PDF, DOCX, XLSX, PNG, JPG, JPEG, max 10MB each)
  - Upload files to MinIO: tickets/{ticket_id}/comments/{comment_id}/
  - Log ticket_activity: commented
  - Fire real-time event: TicketCommented on channel "ticket.{id}"
  - Notify the other party (if client comments → notify staff, if staff comments → notify client)
  - If ticket status is pending_client_response and client posts a comment → auto-transition to in_progress

Return CommentResource: id, body, user (id, name, avatar, role), attachments (id, original_name, mime_type, size_bytes, download_url), created_at.
```

---

### Prompt 5.2 — Cancellation Policy (Backend)

```
In the Ticket module, implement cancellation:

Client Cancellation:
- POST /tickets/{id}/cancel — client cancels own ticket
  - Only allowed if status is in: submitted, waiting_for_assignment, assigned, in_progress, pending_client_response
  - Set status = cancelled_by_client, log activity, notify office

Office Cancellation:
- POST /office/tickets/{id}/cancel — office_admin or service_staff cancels ticket
  Request body: cancellation_reason (required, enum: duplicate_request | insufficient_information | outside_office_scope | request_withdrawn | other), cancellation_note
  Actions:
  - Set status = cancelled_by_office
  - Record cancellation reason
  - Increment office's flag count by +1 (insert into office_flags table)
  - Log audit event with reason
  - Notify client with reason
  - Log ticket_activity: cancelled

Create office_flags table: id, office_id, ticket_id, reason, flagged_by, flagged_at.
```

---

### Prompt 5.3 — Discussion UI (Vue)

```
In src/modules/shared/components/, build TicketDiscussion.vue — a reusable discussion panel used on both the client and staff ticket detail pages.

Features:
- Scrollable chronological message thread, newest at bottom
- Each message bubble: avatar, name, role badge (Client | Staff | Admin), timestamp, body text
- Attachment chips below message body: filename + size + download icon → calls download URL
- "Reply" composer at bottom: textarea + paperclip button to attach files (drag-drop or browse)
- File attachment preview list above the send button (removable)
- Send button disabled when textarea is empty
- Auto-scroll to bottom on new message
- Real-time: subscribe to Laravel Echo channel "ticket.{id}", listen for TicketCommented event, append new message without page refresh
- Show typing indicator when the other party is composing (optional enhancement)

In src/modules/staff/, build TicketProcessingPage.vue:
- Full ticket detail (same info as client's TicketDetailPage)
- Status action buttons: "Start Processing" (assigned → in_progress), "Request Client Response" (in_progress → pending_client_response), "Resolve Ticket" (in_progress → resolved)
- Each action opens a confirmation modal with optional note
- TicketDiscussion panel embedded below
```

---

## PHASE 6 — Evaluation System

### Prompt 6.1 — Evaluation Templates (Backend)

```
In the Evaluation module:

Create migrations:
evaluation_templates: id, name, description, is_active, created_at, updated_at
evaluation_questions: id, template_id (FK), question_text, question_type (five_star | likert | numeric_scale | yes_no | multiple_choice | multi_select | open_text), options (JSON, for choice types), is_required, sort_order
evaluation_responses: id, evaluation_id (FK), question_id (FK), answer_value (JSON)
ticket_evaluations: id, ticket_id (FK unique), client_id (FK), template_id (FK), submitted_at

Create EvaluationTemplateController (system_admin only):
- GET /admin/evaluation-templates
- POST /admin/evaluation-templates — create template with nested questions
- PUT /admin/evaluation-templates/{id} — update template + questions
- PATCH /admin/evaluation-templates/{id}/archive — soft archive

Create EvaluationController:
- GET /tickets/{id}/evaluation-form — return template questions for this ticket's service (only accessible when ticket status = resolved)
- POST /tickets/{id}/evaluation — submit evaluation
  - Validate all required questions answered
  - Create ticket_evaluation and evaluation_responses records
  - Transition ticket status: resolved → closed
  - Log ticket_activity: evaluation_submitted
  - Enable client to create new ticket (clears the block)
  - Notify office admin of new evaluation
```

---

### Prompt 6.2 — Evaluation UI (Vue)

```
In src/modules/client/, build EvaluationPage.vue:

Route: /tickets/{id}/evaluate

Dynamic form rendering based on question types:
- five_star → 5 clickable star icons with hover effect
- likert → 5 radio buttons labeled: Strongly Agree, Agree, Neutral, Disagree, Strongly Disagree
- numeric_scale → horizontal slider 1–10 with value display
- yes_no → two large toggle buttons: Yes / No
- multiple_choice → radio group from options array
- multi_select → checkbox group from options array
- open_text → resizable textarea, max 1000 chars with counter

Form behavior:
- Required questions marked with asterisk
- Submit button disabled until all required questions answered
- On submit: POST /tickets/{id}/evaluation, show success state, redirect to /my-tickets after 3 seconds

Show a banner at the top: "Your feedback helps improve university services. Evaluation is required before submitting your next request."

Block navigation away from this page with a confirmation dialog if form is partially filled (Vue Router beforeRouteLeave guard).
```

---

## PHASE 7 — ARTA Compliance System

### Prompt 7.1 — ARTA Engine (Backend)

```
In the ARTA module:

Create arta_metrics table:
- id, ticket_id (FK unique), classification (simple | complex | highly_technical), allowed_working_days (3 | 7 | 20), start_date, due_date, warning_threshold_date, breach_date, is_warned (bool), is_breached (bool), resolved_within_deadline (bool nullable), created_at

Create ARTAService:
- calculateDueDate(office_id, start_date, classification): Use office_schedules to count forward N working days, skipping closed days and weekends. Return due_date, warning_threshold_date (80% of working days consumed), breach_date (100%).

Create ARTAMonitorMiddleware (runs on every authenticated request):
- Query open tickets past their warning threshold → mark is_warned=true, fire ARTAWarning notification to office_admin and system_admin
- Query open tickets past their due_date → mark is_breached=true, fire ARTABreach notification

Create a scheduled artisan command (artisan arta:check) run every 30 minutes via Laravel Scheduler:
- Same check as middleware but for all open tickets
- Log every breach to audit_logs

Create ARTAController:
- GET /admin/arta/dashboard — compliance rate, total warnings, total breaches, avg resolution time (system_admin + office_admin)
- GET /admin/arta/tickets — paginated list of tickets with ARTA status filter (on_track | warning | breached)
```

---

### Prompt 7.2 — ARTA Dashboard UI (Vue)

```
In src/modules/office-admin/ and src/modules/system-admin/, build ARTADashboardPage.vue:

Summary cards (top row):
- Compliance Rate (large percentage, colored green/yellow/red)
- Total Warnings (orange badge)
- Total Breaches (red badge)
- Avg Resolution Time (in working days)

ARTA Tickets Table:
- Columns: Ticket #, Service, Client, Classification, Due Date, Days Remaining, Status (On Track | Warning | Breached)
- "Days Remaining" cell: green if > 40% time left, yellow if 20–40%, red if < 20%, "OVERDUE" if breached
- Filter by: ARTA status, office (system_admin only), classification
- Sort by due date ascending by default

Add a small ARTA countdown indicator on every ticket card in the queue page. Show days/hours remaining. Pulse animation if in warning state.
```

---

## PHASE 8 — Notifications

### Prompt 8.1 — Notification System (Backend)

```
In the Notification module:

Create notifications table: id, user_id (FK), type, title, body, data (JSON), read_at nullable, created_at.

Create a BaseNotification class and concrete notification classes for each event:
- TicketCreatedNotification
- TicketAssignedNotification
- TicketCommentedNotification
- TicketTransferredNotification
- TicketResolvedNotification
- TicketCancelledNotification
- EvaluationAvailableNotification
- ARTAWarningNotification
- ARTABreachNotification

Each notification: inserts a record to the notifications table + broadcasts on Laravel Reverb private channel "notifications.{user_id}".

Create NotificationController:
- GET /notifications — paginated list, newest first, unread count in header
- PATCH /notifications/{id}/read — mark single as read
- PATCH /notifications/read-all — mark all as read
- DELETE /notifications/{id} — delete notification

All routes: auth:sanctum protected.
```

---

### Prompt 8.2 — Notification UI (Vue)

```
In src/modules/shared/, build the notification system:

1. useNotificationStore (Pinia):
   - State: notifications (array), unreadCount
   - Actions: fetchNotifications(), markRead(id), markAllRead()
   - On store init: subscribe to Laravel Echo private channel "notifications.{user_id}", listen for NotificationSent event, prepend to notifications array, increment unreadCount

2. NotificationBell.vue (used in all layout headers):
   - Bell icon with unread count badge (red, hides when 0)
   - Click toggles NotificationPanel.vue dropdown

3. NotificationPanel.vue:
   - Tabs: Unread | All
   - Each item: icon (by notification type), title, body excerpt, time ago
   - Click notification: mark as read + navigate to relevant ticket
   - "Mark all read" button at top
   - Empty state illustration when no notifications

4. ToastNotification.vue (global):
   - Slides in from top-right when real-time notification arrives
   - Shows title + body, auto-dismisses after 5 seconds
   - Click to navigate to ticket
   - Mount in App.vue root
```

---

## PHASE 9 — Reporting & Analytics

### Prompt 9.1 — Reports Backend

```
In the Report module:

Create ReportController with these endpoints (all protected by auth:sanctum):

Office Reports (office_admin: own office | system_admin: all):
- GET /reports/office/{id}?period=week|month|year → { total_tickets, open_tickets, resolved_tickets, cancelled_tickets, flag_count, flag_rate, arta_compliance_rate, performance_score }

Staff Reports (office_admin: own office staff):
- GET /reports/staff/{id}?period= → { assigned_count, resolved_count, avg_resolution_time_hours, avg_evaluation_rating, cancellation_count }

Service Reports:
- GET /reports/service/{id}?period= → { ticket_volume, avg_resolution_time, transfer_frequency, avg_evaluation_rating }

Evaluation Reports:
- GET /reports/evaluations?office_id=&service_id=&period= → { completion_rate, avg_satisfaction, highest_rated_service, lowest_rated_service, open_text_responses }

University Dashboard (system_admin only):
- GET /reports/university?period= → { total_tickets, office_rankings (sorted by performance_score), service_rankings, arta_rankings, daily_ticket_volume (array for chart) }

Performance Score formula: (resolved_tickets / total_tickets * 60) + (arta_compliance_rate * 30) - (flag_rate * 10). Clamp to 0–100.

Create a report_snapshots table for caching heavy report queries (snapshot_type, filters_hash, data JSON, generated_at).
```

---

### Prompt 9.2 — Reports & Dashboard UI (Vue)

```
Build reporting UIs across the portals:

1. src/modules/system-admin/UniversityDashboardPage.vue:
   - KPI cards: Total Tickets, Active Tickets, ARTA Compliance Rate, Avg Resolution Time
   - Line chart: daily ticket volume over selected period (use a charting library)
   - Office Rankings table: rank, office name, performance score bar, ticket count, compliance rate
   - Period filter: This Week | This Month | This Year

2. src/modules/office-admin/OfficeDashboardPage.vue:
   - Same KPI cards scoped to own office
   - Staff Performance table: staff name, assigned, resolved, avg rating, avg resolution time
   - Service Breakdown table: service name, volume, avg rating, transfer count

3. src/modules/office-admin/EvaluationReportsPage.vue:
   - Avg satisfaction score (large visual)
   - Per-question breakdown (star ratings, likert distributions as bar charts)
   - Recent open-text feedback list (paginated)

4. src/modules/staff/StaffDashboardPage.vue:
   - Personal stats: assigned today, resolved this week, avg rating
   - My Tickets table with status filter

Use a shared PeriodSelector.vue component (Week / Month / Year / Custom Range).
Use recharts or Chart.js for all charts. Keep charts responsive.
```

---

## PHASE 10 — Security, Audit & RBAC

### Prompt 10.1 — Security Middleware Stack (Backend)

```
In usm-agapay-backend, implement the complete middleware stack:

1. SecureHeadersMiddleware: Apply to all responses:
   - Content-Security-Policy: default-src 'self'
   - X-Frame-Options: DENY
   - X-Content-Type-Options: nosniff
   - Referrer-Policy: strict-origin-when-cross-origin
   - Permissions-Policy: geolocation=(), microphone=(), camera=()

2. RateLimitMiddleware: Configure named rate limiters in RouteServiceProvider:
   - "login": 10 requests/minute per IP
   - "ticket-create": 5 requests/10 minutes per user
   - "comments": 20 requests/minute per user
   - "api": 100 requests/minute per user

3. SecureUploadMiddleware:
   - Check MIME type against allowlist: pdf, docx, xlsx, png, jpg, jpeg
   - Block: exe, bat, cmd, php, js, sh, apk
   - Enforce 10 MB max per file
   - Validate file extension matches MIME type (prevent MIME spoofing)
   - Log any blocked upload attempt to audit_logs

4. ActivityMonitorMiddleware:
   - Count failed login attempts per IP per 10-minute window
   - If > 5 failed attempts: log security event, return 429
   - Detect abnormal request patterns: > 50 unique endpoints per minute per user → flag

Register all middleware in Kernel.php with correct priority ordering.
```

---

### Prompt 10.2 — Audit Logging (Backend)

```
In the Audit module:

Create audit_logs table:
- id (bigint), user_id (FK nullable), user_role, action (varchar 100), resource_type, resource_id, old_values (JSON nullable), new_values (JSON nullable), ip_address, user_agent, created_at (no updated_at — immutable)

Create AuditLogger service (singleton, bound in AppServiceProvider):
- log(action, resource_type, resource_id, old_values, new_values): resolves current auth user from request, captures IP and user agent, inserts to audit_logs. Never throws — wrap in try-catch, fail silently to not disrupt main flow.

Create AuditLogMiddleware: automatically logs these actions by intercepting responses:
- POST /auth/* → Login / Logout
- POST /admin/users/*/role → Role Assignment
- POST /admin/users/*/status → Status Change
- POST /tickets → Ticket Created
- POST /office/tickets/*/assign → Ticket Assigned
- POST /office/tickets/*/transfer → Ticket Transferred
- POST /office/tickets/*/cancel → Ticket Cancelled (office)
- POST /tickets/*/cancel → Ticket Cancelled (client)
- POST /tickets/*/evaluation → Evaluation Submitted

Create AuditController (system_admin only):
- GET /admin/audit-logs — paginated with filters: user_id, action, resource_type, date range, IP address
- Audit logs are READ ONLY — no update or delete endpoints.
```

---

### Prompt 10.3 — System Admin Portal UI (Vue)

```
In src/modules/system-admin/, build:

1. UserManagementPage.vue:
   - Paginated user table: Avatar, Name, Email, Type, Role, Status, Joined
   - Filters: role, status, user_type, search
   - Row actions: Edit Role (dropdown), Edit Status (dropdown)
   - Status badges: Active=green, Warning=yellow, Suspended=orange, Disabled=red

2. AuditLogPage.vue:
   - Chronological table: Timestamp, User, Role, Action, Resource, IP Address
   - Filters: date range picker, action type, user search
   - Expandable row to show old_values / new_values JSON diff
   - Export to CSV button

4. SystemSettingsPage.vue (future config panel placeholder):
   - ARTA thresholds display (read-only for now)
   - System version and health status

All pages use consistent DataTable.vue with server-side pagination.
```

---

## PHASE 11 — Real-Time Integration & Polish

### Prompt 11.1 — Real-Time Wiring (Vue)

```
In usm-agapay-frontend, complete the Laravel Echo / Reverb real-time wiring:

1. In src/composables/useTicketChannel.js:
   - Accept ticketId as param
   - Subscribe to private channel "ticket.{ticketId}" on mount, leave on unmount
   - Listen for events:
     - TicketStatusChanged → update ticket status in local state, show toast
     - TicketCommented → append comment to discussion thread
     - TicketAssigned → update assigned staff display
     - TicketTransferred → update service/office display, show transfer notice banner

2. In src/composables/useOfficeChannel.js (for office_admin and service_staff):
   - Subscribe to private channel "office.{officeId}"
   - Listen for TicketCreated → prepend to office queue table with animation
   - Listen for TicketUpdated → update ticket status in queue in real-time

3. Ensure all private channels are authenticated:
   - Configure Laravel Echo's authEndpoint: /broadcasting/auth
   - Backend: register BroadcastServiceProvider, define channel authorization in routes/channels.php
   - Authorize "ticket.{id}" for: ticket owner, assigned staff, office_admin of ticket's office, system_admin
   - Authorize "office.{id}" for: office_admin and service_staff of that office
   - Authorize "notifications.{userId}" for: the matching authenticated user only
```

---

### Prompt 11.2 — Final UI Polish & Shared Components

```
In usm-agapay-frontend, build and finalize all shared components:

1. StatusBadge.vue — renders a colored pill for any ticket status. Map each status to a Tailwind color class.

2. ARTABadge.vue — shows "Simple 3d | Complex 7d | Highly Technical 20d" with color coding.

3. PriorityBadge.vue — Low/Normal/High/Urgent with color.

4. ConfirmModal.vue — reusable modal with title, message, confirm/cancel buttons. Emits confirm/cancel events.

5. EmptyState.vue — illustration + title + subtitle + optional action button. Used on all empty list states.

6. LoadingSkeleton.vue — skeleton placeholder rows for table loading states.

7. ErrorBoundary.vue — catches API errors globally, shows user-friendly error messages. Map HTTP status codes to messages:
   - 401: "Your session has expired. Please log in again." → redirect to login
   - 403: "You don't have permission to do this."
   - 409: "You already have an active ticket."
   - 422: Display validation errors inline
   - 429: "Too many requests. Please slow down."
   - 500: "Something went wrong on our end. Please try again."

8. Apply consistent page titles using Vue Router meta.title + a usePageTitle composable that sets document.title to "{Page Name} — USM Agapay".

9. Ensure all forms have proper loading, success, and error states.
10. Add aria-label attributes to all icon-only buttons for accessibility.
```

---

## PHASE 12 — Deployment & Production Readiness

### Prompt 12.1 — Deployment Configuration

```
The Docker orchestration lives in the separate usm-agapay-deploy repo (not in backend or frontend).
Do NOT create docker-compose.yml inside usm-agapay-backend or usm-agapay-frontend —
the deploy repo references them as sibling build contexts.

Work to do IN usm-agapay-backend:

1. Create docker/php/Dockerfile for the Laravel API:
   - Base: php:8.4-cli-alpine (NOT fpm — the app uses `php artisan serve --no-reload`)
   - Install SQL Server ODBC driver + pdo_sqlsrv extension, pcntl, bcmath, zip
   - Copy composer.json, run composer install --no-dev --optimize-autoloader
   - Set proper file permissions for storage and bootstrap/cache
   - CMD: ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]

2. Create artisan commands:
   - artisan app:setup — runs migrations, seeds default data (offices, services, admin user), links storage
   - artisan arta:check — ARTA monitoring sweep (scheduled every 30 minutes via backend-scheduler container)


3. Create a DatabaseSeeder that seeds QA demo users:
   - qa.client@usm.test       | role=client        | status=active | google_id=null
   - qa.staff@usm.test        | role=service_staff | status=active | google_id=null
   - qa.office.admin@usm.test | role=office_admin  | status=active | google_id=null
   - qa.system.admin@usm.test | role=system_admin  | status=active | google_id=null
   Also seed the 8 default offices and example services.

4. Create a production .env.example with all required variables documented.
   Key production values:
   - APP_URL=https://agapay-api.usm.edu.ph
   - FRONTEND_URL=https://agapay.usm.edu.ph
   - DB_CONNECTION=sqlsrv

5. Add GitHub Actions CI workflow in usm-agapay-backend (.github/workflows/ci.yml):
   - On push to main: run `docker compose --profile test run --rm backend-test` for PHPUnit,
     then `docker compose build backend-api` to verify the image builds.

Work to do IN usm-agapay-frontend:

6. Ensure Dockerfile exists for the Vue frontend:
   - Stage 1 (node:20-alpine): npm ci && npm run build
   - Stage 2 (nginx:1.27-alpine): copy dist/ and the project nginx.conf
   - nginx.conf must handle SPA routing: try_files $uri $uri/ /index.html

7. Add GitHub Actions CI workflow in usm-agapay-frontend (.github/workflows/ci.yml):
   - On push to main: run npm ci && npm run build to verify the build.
```

---

### Prompt 12.2 — Production Readiness Checklist Validation

```
In usm-agapay-backend, create a diagnostic artisan command: artisan app:health-check

The command checks and reports on each item from the production readiness checklist:

✅ RBAC: verify all role middleware is registered on protected routes
✅ Middleware: verify all 12 middleware classes exist and are registered in Kernel.php
✅ Rate Limiting: verify rate limiters are defined for login, ticket-create, comments, api
✅ File Validation: verify SecureUploadMiddleware is active on upload routes
✅ Audit Logging: verify AuditLogMiddleware is active, insert a test audit log, read it back
✅ Backup Config: check DB_BACKUP_ENABLED env var is set
✅ Real-Time: ping Laravel Reverb WebSocket server and report connection status
✅ ARTA Config: verify ARTA classification thresholds are set (3/7/20 days)
✅ Queue Worker: check if queue is processing (check failed_jobs table count)
✅ Environment: confirm APP_ENV=production, APP_DEBUG=false, HTTPS configured

Print a color-coded summary table. Exit with code 1 if any critical check fails.
This command should be run as the final step before going live.
```

---

## PHASE 13 — Gap Coverage (Critical Completeness Prompts)

> Run these **after** all Phase 0–13 prompts are complete. Each one closes a specific gap that vibecoding tools commonly skip or implement incorrectly.

---

### Prompt 13.1 — ARTA Working-Day Calculator (Verified Algorithm)

```
In usm-agapay-backend, implement a rigorously tested ARTA working-day calculator
in the ARTA module.

Create app/Modules/ARTA/Services/ARTADateCalculator.php:

Method: calculate(int $officeId, Carbon $startDate, string $classification): ARTADates

ARTADates value object: { due_date: Carbon, warning_date: Carbon, breach_date: Carbon }

Working-day counting algorithm:
1. Load the office's schedule from office_schedules table for the given office_id.
   Build a map of day_of_week (0=Sunday … 6=Saturday) → is_open (bool).
2. Determine allowed_days from classification:
   - simple → 3, complex → 7, highly_technical → 20
3. Starting from the day AFTER $startDate, iterate forward day by day.
   Count a day as a working day only if:
   - The office_schedules map shows that day_of_week is open (is_closed = false)
   - (Do NOT additionally filter by PHP date('N') — rely solely on the office schedule)
4. Stop when working_day_count == allowed_days. That date is due_date.
5. warning_date: the date when 80% of allowed working days have elapsed
   (floor(allowed_days * 0.8) working days from startDate).
6. breach_date == due_date (100% threshold).

Edge cases to handle explicitly:
- Office with no schedules → throw ARTAConfigurationException with message
  "Office {id} has no schedule configured. ARTA due date cannot be calculated."
- Office with all days closed → throw same exception.
- startDate on a non-working day → still count from the next working day.

Create a second method: getRemainingWorkingDays(int $officeId, Carbon $fromDate, Carbon $toDate): int
Returns the count of working days between two dates using the same office schedule.
Used by the ARTA dashboard for "days remaining" display.

Write PHPUnit tests in tests/Unit/ARTADateCalculatorTest.php covering:
- Standard Mon–Fri office, simple (3 days): verify exact due_date
- Office closed on Wednesdays: verify Wednesday is skipped
- Office with Sat–Sun open (non-standard): verify weekends count
- Start date on a Friday with Mon–Fri office: next working day is Monday
- Highly technical (20 days) spanning multiple closed days
- Warning threshold is exactly the floor of 80% working days
- Exception thrown when no schedule exists
- Exception thrown when all days are closed

Mock the database in tests using SQLite :memory: — the backend-test Docker service (profile: test) is already configured for this. Run tests with:
  docker compose --profile test run --rm backend-test
```

---

### Prompt 13.2 — Secure File Downloads via Pre-Signed MinIO URLs

```
In usm-agapay-backend, implement secure file download authorization for all ticket attachments.

Problem: Files stored in MinIO must never be publicly accessible. Every download must be
authorized and delivered via a short-lived pre-signed URL.

1. MinIO Bucket Policy:
   - Set the USM Agapay bucket to PRIVATE (no public access).
   - Document the required MinIO bucket policy JSON in a comment in config/filesystems.php.

2. Create AttachmentController:
   GET /attachments/{id}/download — authenticated route

   Authorization logic (enforce strictly — return 403 on failure):
   - Load the attachment record including ticket_id, comment_id, user_id.
   - Resolve the ticket from ticket_id.
   - Allow access if the requesting user is ANY of:
     a. The ticket's client (ticket.client_id == auth user id)
     b. The staff member assigned to the ticket (ticket_assignments.staff_id)
     c. Any office_admin whose office_id matches ticket.office_id
     d. system_admin role
   - Deny everyone else with 403 "You are not authorized to download this file."

   Pre-signed URL generation:
   - Use Storage::disk('minio')->temporaryUrl($path, now()->addMinutes(15))
   - Return JSON: { download_url: "...", expires_at: "ISO8601 timestamp", filename: "original_name" }
   - Do NOT redirect directly to the URL — let the frontend handle the redirect.
     This keeps the authorization check in Laravel's control.

3. Update all API responses that include attachments (CommentResource, TicketResource):
   - Replace any raw storage_path field with a route URL pointing to GET /attachments/{id}/download
   - Never expose the raw MinIO path or bucket name in any API response.

4. Update the Vue TicketDiscussion.vue attachment chips:
   - On download click: call GET /attachments/{id}/download to get the pre-signed URL,
     then open it in a new tab via window.open(url, '_blank').
   - Show a loading spinner on the chip while the URL is being fetched.
   - If the request returns 403, show an inline error: "You no longer have access to this file."

5. Write a feature test: FileDownloadAuthorizationTest.php
   - Verify client can download their own ticket's attachment
   - Verify a different client CANNOT download another user's attachment (403)
   - Verify unassigned staff CANNOT download (403)
   - Verify assigned staff CAN download
   - Verify office_admin of correct office CAN download
   - Verify office_admin of WRONG office CANNOT download (403)
```

---

### Prompt 13.3 — ClamAV Virus Scanning Integration

```
In usm-agapay-backend, integrate ClamAV virus scanning into the file upload pipeline.

1. Install the PHP ClamAV wrapper: composer require xenolope/quahog

2. Add to .env:
   CLAMAV_HOST=clamav
   CLAMAV_PORT=3310
   CLAMAV_ENABLED=true
   CLAMAV_TIMEOUT=30

3. Create app/Modules/Security/Services/VirusScanService.php:

   Method: scan(UploadedFile $file): ScanResult
   ScanResult value object: { passed: bool, threat_name: string|null }

   Implementation:
   - If CLAMAV_ENABLED=false in env, return ScanResult(passed: true) immediately (dev bypass).
   - Connect to ClamAV via TCP socket using config values.
   - Stream the file contents to ClamAV using the INSTREAM command.
   - Parse the response: "stream: OK" → passed, "stream: {THREAT} FOUND" → failed with threat_name.
   - On connection failure (ClamAV unavailable): log a critical error to Laravel's log channel,
     return ScanResult(passed: false, threat_name: "SCAN_UNAVAILABLE").
     Do NOT silently pass the file — fail safe.

4. Integrate into SecureUploadMiddleware, AFTER MIME/extension validation:
   - Call VirusScanService::scan() on every uploaded file.
   - If scan fails (threat found OR scanner unavailable):
     a. Delete the temporary uploaded file immediately.
     b. Log to audit_logs: action=file_scan_blocked, metadata includes filename, mime_type, threat_name, user_id, ip_address.
     c. Return 422 JSON: { message: "File was rejected by the security scanner.", file: "original_filename" }
   - If multiple files are uploaded in one request, scan all of them before processing any.
     If any single file fails, reject the entire request and delete all temp files.

5. Note for usm-agapay-deploy: add clamav service to docker-compose.yml in the deploy repo:
   clamav:
     image: clamav/clamav:latest
     ports: ["3310:3310"]
     volumes: ["clamav_data:/var/lib/clamav"]
   Include freshclam (signature updater) as part of the clamav container startup.
   Add CLAMAV_HOST=clamav to the backend-api environment in docker-compose.yml.

6. Update the artisan app:health-check command (Prompt 13.2) to also check:
   ✅ ClamAV: ping ClamAV socket, report version and signature database date.
```

---

### Prompt 13.4 — Office Performance Score Real-Time Recalculation

```
In usm-agapay-backend, implement a live performance score system for offices so that
reports always reflect current data rather than stale snapshots.

1. Create office_stats table migration:
   - id, office_id (FK unique), total_tickets, open_tickets, resolved_tickets,
     cancelled_tickets, flag_count, arta_compliant_count, arta_total_count,
     performance_score (decimal 5,2), last_calculated_at, created_at, updated_at

2. Create app/Modules/Report/Services/OfficeScoreService.php:

   Method: recalculate(int $officeId): OfficeStats

   Formula (match implementation plan exactly):
   - flag_rate = flag_count / max(total_tickets, 1)
   - arta_compliance_rate = arta_compliant_count / max(arta_total_count, 1)
   - resolved_rate = resolved_tickets / max(total_tickets, 1)
   - performance_score = (resolved_rate * 60) + (arta_compliance_rate * 30) - (flag_rate * 10)
   - Clamp result: max(0, min(100, performance_score))

   Upsert the result into office_stats. Return the updated OfficeStats model.

3. Dispatch RecalculateOfficeScoreJob (a queued job) after every event that changes the score:
   - After any ticket is resolved (→ resolved_tickets +1, arta_compliant_count updated)
   - After any office cancellation flag is inserted (→ flag_count +1)
   - After any ARTA breach is recorded (→ arta_total_count +1, arta_compliant_count updated)
   - After any ticket is created (→ total_tickets +1, open_tickets +1)

   The job: calls OfficeScoreService::recalculate($officeId), then broadcasts an
   OfficeStatsUpdated event on the private channel "office.{officeId}" so the
   Vue dashboard updates in real-time without a page refresh.

4. Update the reporting endpoint GET /reports/office/{id} to read from office_stats first
   (cache hit), and fall back to live calculation only if office_stats.last_calculated_at
   is older than 5 minutes or the record doesn't exist.

5. Update the University Dashboard endpoint GET /reports/university to pull
   office_rankings from office_stats ordered by performance_score DESC.

6. Update OfficeDashboardPage.vue (Vue):
   - Subscribe to the "office.{officeId}" channel and listen for OfficeStatsUpdated.
   - On event: update the KPI cards (total tickets, resolved, flags, performance score)
     in real-time with a brief highlight animation on changed values.

7. Write a unit test OfficeScoreServiceTest.php:
   - 10 tickets resolved, 0 flags, 100% ARTA → score = 90.0
   - 5 resolved out of 10, 2 flags, 80% ARTA → verify formula
   - 0 tickets → score = 0, no division by zero
   - Score clamps at 0 minimum (cannot go negative)
   - Score clamps at 100 maximum
```

---

### Prompt 13.5 — Evaluation Template Assignment UI & Full Template Manager

```
In usm-agapay-frontend, build the complete Evaluation Template management flow
that closes the gap between template creation and service assignment.

In src/modules/system-admin/evaluations/:

1. EvaluationTemplateListPage.vue:
   Route: /admin/evaluation-templates
   - Table: Template Name, Description, Question Count, Assigned Services Count, Status (Active/Archived)
   - Actions: Create, Edit, Archive, Preview
   - "Assigned Services" count is a clickable badge that opens a slide-over panel
     listing which services use this template.

2. EvaluationTemplateFormPage.vue (create and edit):
   Route: /admin/evaluation-templates/create and /admin/evaluation-templates/{id}/edit

   Header section: Template Name (required), Description.

   Question Builder (the core of this page):
   - "Add Question" button opens an inline question editor row.
   - Each question row has:
     a. Question text input (required)
     b. Question type selector (dropdown): Five-Star Rating, Likert Scale, Numeric Scale,
        Yes/No, Multiple Choice, Multi-Select, Open Text
     c. Required toggle
     d. Options editor (shown only for Multiple Choice and Multi-Select):
        - Dynamic list of option inputs with add/remove buttons
     e. Drag handle for reordering (updates sort_order)
     f. Delete question button with confirmation
   - Questions reorder via drag-and-drop (use @vueuse/core useSortable or a lightweight DnD lib).
   - Minimum 1 question required to save.

   Preview panel (right side or modal):
   - Live preview of how the form will look to the client as questions are added/edited.
   - Renders the same dynamic form components as EvaluationPage.vue (reuse them).

3. TemplatePreviewModal.vue (reusable):
   - Opens from both the list page and form page.
   - Shows the full interactive evaluation form as the client would see it.
   - All inputs functional but submission is disabled (read-only preview mode).
   - Header banner: "Preview Mode — Submissions are disabled."

4. Service → Template Assignment (close the gap):
   Update ServiceFormPage.vue (built in Prompt 2.4):
   - The "Evaluation Template" field must be a searchable dropdown that:
     a. Loads all active templates via GET /admin/evaluation-templates
     b. Displays template name + question count in each option
     c. Shows a "Preview" icon button next to the selected template that opens TemplatePreviewModal
     d. Allows clearing the selection (nullable field)
   - When saving a service, show a warning if no evaluation template is assigned:
     "This service has no evaluation template. Clients will not be asked to rate this service."
     (Non-blocking — allow save anyway.)

5. Bulk Template Assignment Page:
   Route: /admin/evaluation-templates/{id}/assign-services
   - Two-panel layout: left = unassigned services, right = services using this template.
   - Drag services between panels OR use checkboxes + "Assign" / "Remove" buttons.
   - Save calls PATCH /admin/services/{id} for each changed service.
   - Show service name, office name, and current template name in each row.
```

---

### Prompt 13.6 — API-Wide Pagination, Sorting & Filter Standardization

```
In usm-agapay-backend, audit and standardize all paginated list endpoints to use
a consistent query parameter interface and response envelope.

1. Create a QueryFilterTrait (app/Traits/QueryFilterTrait.php) that any controller
   can use via `use QueryFilterTrait;`. It provides:

   applyFilters(Builder $query, Request $request, array $allowedFilters): Builder
   - Iterates $allowedFilters array.
   - For each filter key present in the request query string, applies a WHERE clause.
   - Supports filter types: exact match, partial match (LIKE %value%), date range (from/to),
     boolean, enum (validates value is in allowed list).

   applySorting(Builder $query, Request $request, string $defaultColumn, array $allowedColumns): Builder
   - Reads ?sort_by= and ?sort_dir= (asc|desc, default asc).
   - Only allows columns listed in $allowedColumns to prevent SQL injection.
   - Falls back to $defaultColumn if sort_by is not in allowedColumns.

   applyPagination(Builder $query, Request $request): LengthAwarePaginator
   - Reads ?page= (default 1) and ?per_page= (default 20, max 100).
   - Clamps per_page to 100.

2. Create a PaginatedResource wrapper (app/Http/Resources/PaginatedResource.php):
   Wraps a LengthAwarePaginator into a consistent envelope:
   {
     "data": [...],
     "meta": {
       "current_page": 1,
       "last_page": 5,
       "per_page": 20,
       "total": 98,
       "from": 1,
       "to": 20
     },
     "links": {
       "first": "...",
       "last": "...",
       "prev": null,
       "next": "..."
     }
   }

3. Apply QueryFilterTrait to ALL list endpoints. Required filters per endpoint:

   GET /admin/users: search (name, email partial), role (exact), status (exact), user_type (exact)
   GET /offices: search (name, code), is_active (bool)
   GET /services: search (name), office_id (exact), arta_classification (exact), is_active (bool)
   GET /office/tickets: status (exact), assigned_staff_id (exact), arta_status (on_track|warning|breached), date_from, date_to
   GET /staff/tickets: status (exact), date_from, date_to
    GET /admin/audit-logs: user_id (exact), action (partial), resource_type (exact), date_from, date_to, ip_address (partial)
    GET /notifications: read (bool)
   GET /admin/arta/tickets: arta_status (exact), office_id (exact), classification (exact)
   GET /tickets/{id}/comments: no filters needed (always chronological ASC)

4. Apply consistent sorting defaults:
   - Users → created_at DESC
   - Tickets → created_at DESC
   - Audit logs → created_at DESC
   - Notifications → created_at DESC
   - Office queue → arta due_date ASC (most urgent first)

5. Write a feature test PaginationStandardizationTest.php:
   - Verify every list endpoint returns the correct meta envelope structure
   - Verify per_page is clamped at 100 (send per_page=999, expect 100)
   - Verify sort_by injection attempt (sort_by=password) is ignored
   - Verify date_from/date_to filtering works correctly on ticket endpoints
```

---

### Prompt 13.7 — Mobile-Responsive UI Audit & Fixes

```
In usm-agapay-frontend, perform a complete mobile responsiveness audit and implement fixes
so the entire system is fully usable on 375px–430px viewport widths (iPhone SE to iPhone 15 Pro Max).

Apply the following responsive patterns across all pages:

1. Navigation & Layouts:
   - All 4 layouts (ClientLayout, StaffLayout, AdminLayout, GuestLayout):
     Sidebar collapses to a bottom tab bar on mobile (≤ md breakpoint).
     Bottom tab bar: max 5 items with icon + short label. "More" overflow menu for extras.
   - Header: on mobile, hide page subtitle. Show only page title + notification bell + avatar.
   - Notification panel: full-screen drawer on mobile instead of dropdown.

2. Data Tables → Card Lists (ALL tables):
   Create a ResponsiveTable.vue component that:
   - Renders as a standard <table> on md+ screens.
   - Renders as a stack of <div> cards on < md screens.
   - Each card shows the row data as label: value pairs.
   - Action buttons appear at the bottom of each card.
   - Apply this component to: UserManagementPage, AuditLogPage, OfficeTicketQueuePage,
     MyTicketsPage, StaffDashboardPage, ServiceListPage, EvaluationTemplateListPage,
      ARTADashboardPage ticket table.

3. Ticket Creation Wizard (Prompt 3.4):
   - Step indicators: horizontal on desktop, vertical compact list on mobile.
   - File upload zone: tap-to-browse on mobile (drag-drop is desktop-only).
   - Each step takes full viewport height on mobile with sticky Next/Back buttons at bottom.

4. Ticket Detail & Discussion (Prompts 3.5 and 5.3):
   - On mobile: show tabs instead of side-by-side layout: "Details" | "Discussion" | "Activity"
   - Discussion composer: textarea expands upward above keyboard (use CSS env(keyboard-inset-height) or VirtualKeyboard API where supported).

5. Evaluation Form (Prompt 6.2):
   - Likert scale: stack the 5 radio options vertically on mobile with full-width tap targets (min 44px height).
   - Numeric slider: full-width with large thumb (min 32px).
   - Star rating: star size minimum 36px, spaced for fat-finger tapping.

6. ARTA Dashboard (Prompt 7.2):
   - Summary cards: 2×2 grid on mobile instead of 4-column row.
   - ARTA table: use ResponsiveTable card layout.

7. Reports & Dashboards (Prompt 10.2):
   - Charts: use responsive container wrappers (recharts ResponsiveContainer).
   - On mobile, stack all KPI cards vertically. Reduce chart height to 220px.

8. Modals:
   - All modals (AssignModal, TransferModal, ConfirmModal, TemplatePreviewModal):
     Full-screen sheet on mobile (slides up from bottom) instead of centered dialog.
   - Use Tailwind's sm: prefix to switch between bottom sheet and dialog styles.

9. Forms:
   - All input fields: min height 48px on mobile (touch target compliance).
   - Dropdown selects: use native <select> on mobile for better UX.
   - Date pickers: use native <input type="date"> on mobile.

10. Test breakpoints: add a visual breakpoint indicator in dev mode only
    (APP_ENV != production) showing current Tailwind breakpoint (xs/sm/md/lg/xl)
    in the bottom-left corner of the screen.
```

---

### Prompt 13.8 — End-to-End Feature Tests (Full System Verification)

```
In usm-agapay-backend, write a comprehensive feature test suite that validates every
major flow in the system end-to-end, using Laravel's HTTP testing tools against
a test database (SQLite in-memory or dedicated MSSQL test DB).

Create tests/Feature/ with these test files:

1. TicketLifecycleTest.php — the most critical test:
   - Client creates ticket → status = submitted → waiting_for_assignment ✓
   - Office admin assigns to staff → status = assigned ✓
   - Staff starts processing → status = in_progress ✓
   - Staff requests client response → status = pending_client_response ✓
   - Client posts comment → status = in_progress ✓
   - Staff resolves → status = resolved, evaluation_pending ✓
   - Client submits evaluation → status = closed ✓
   - Client can now create a new ticket ✓
   - Verify audit_log has entries for every status transition ✓
   - Verify notification records exist for every key event ✓

2. SingleActiveTicketTest.php:
   - Client with active ticket cannot create a second ticket (409) ✓
   - Client with resolved-but-unevaluated ticket cannot create new ticket (403) ✓
   - Client with closed ticket can create new ticket ✓
   - Client with cancelled ticket can create new ticket ✓

3. ARTAComplianceTest.php:
   - Simple ticket: due_date is exactly 3 working days from assignment ✓
   - Warning is triggered at 80% elapsed time ✓
   - Breach is triggered at 100% elapsed time ✓
   - Office with closed Wednesday: Wednesday skipped in working day count ✓
   - Resolved within deadline → arta_metrics.resolved_within_deadline = true ✓

4. TransferTest.php:
   - Transfer routes ticket to correct destination office ✓
   - Transfer history is preserved ✓
   - Client receives notification on transfer ✓
   - Cannot transfer to inactive service (422) ✓
   - Cannot transfer to same service (422) ✓

6. EvaluationGateTest.php:
   - Cannot create ticket while evaluation is pending ✓
   - Evaluation submission closes ticket ✓
   - Cannot submit evaluation twice on same ticket ✓
   - Evaluation answers are persisted correctly for all 7 question types ✓

7. AuthorizationTest.php:
   - Client cannot access /office/* routes (403) ✓
   - Service staff cannot access /admin/* routes (403) ✓
   - Office admin can only access own office's tickets (403 for other offices) ✓
   - Client cannot view another client's ticket (403) ✓
   - Unauthenticated requests to protected routes return 401 ✓
   - Suspended user cannot perform any actions (403) ✓

8. FileSecurityTest.php:
   - EXE file upload is rejected (422) ✓
   - PHP file upload is rejected (422) ✓
   - File over 10MB is rejected (422) ✓
   - MIME spoofing (exe file renamed to .jpg) is rejected (422) ✓
   - Valid PDF upload succeeds ✓
   - Non-owner cannot download attachment (403) ✓
   - Assigned staff CAN download attachment (200) ✓

9. CancellationTest.php:
   - Client cancellation sets status = cancelled_by_client ✓
   - Office cancellation requires a reason (422 without reason) ✓
   - Office cancellation increments office flag_count by 1 ✓
   - Office cancellation triggers performance score recalculation ✓

10. NotificationTest.php:
    - Ticket created → client receives notification ✓
    - Ticket assigned → client and staff receive notifications ✓
    - Comment posted → other party receives notification ✓
    - All notification records have correct type, title, and ticket reference ✓

Configure a TestCase base class with:
- RefreshDatabase trait
- actingAsRole(string $role) helper that creates and authenticates a user with given role
- actingAsOfficeAdmin(Office $office) helper
- createTicketInStatus(string $status) helper that fast-forwards a ticket to any status
```

---

## QUICK REFERENCE — Complete Prompt Execution Order

| Phase  | Prompt   | What It Builds                                                                          |
| ------ | -------- | --------------------------------------------------------------------------------------- |
| 0      | 0.1      | Laravel 12/PHP 8.4 API scaffold, packages, modular folder structure, health-check route |
| 0      | 0.2      | Vue 3 frontend, router, Pinia stores, layouts, Nginx SPA config                         |
| 1      | 1.1      | Google OAuth backend, QA demo login, user model, Sanctum tokens                         |
| 1      | 1.2      | Login page, QA demo dropdown, OAuth callback, route guards                              |
| 2      | 2.1      | Admin user CRUD, role & status management                                               |
| 2      | 2.2      | Offices, schedules, office seeder                                                       |
| 2      | 2.3      | Services, ARTA classification, service seeder                                           |
| 2      | 2.4      | Office/service admin UI, schedule editor                                                |
| 3      | 3.1      | Ticket schema, model, ticket number generator                                           |
| 3      | 3.2      | Ticket creation and single-ticket rule                                                  |
| 3      | 3.3      | Status transitions, resolve, client cancel                                              |
| 3      | 3.4      | 4-step ticket creation wizard (Vue)                                                     |
| 3      | 3.5      | My tickets list, ticket detail, activity feed (Vue)                                     |
| 4      | 4.1      | Assignment & reassignment, office queue endpoint                                        |
| 4      | 4.2      | Transfer flow, transfer history                                                         |
| 4      | 4.3      | Kanban queue, assign modal, transfer modal (Vue)                                        |
| 5      | 5.1      | Discussion comments, attachments, real-time events                                      |
| 5      | 5.2      | Cancellation (client + office), office flags                                            |
| 5      | 5.3      | Chat discussion panel, staff processing page (Vue)                                      |
| 6      | 6.1      | Evaluation templates, question types, submission, ticket close                          |
| 6      | 6.2      | Dynamic evaluation form with required gate (Vue)                                        |
| 7      | 7.1      | ARTA engine framework, warning/breach detection, scheduler                              |
| 7      | 7.2      | ARTA compliance dashboard, countdown indicators (Vue)                                   |
| 8      | 8.1      | Notification event classes, DB storage, Reverb broadcast                                |
| 9      | 9.2      | Notification bell, panel, toast, real-time subscribe (Vue)                              |
| 10     | 10.1     | Office, staff, service, evaluation, university report endpoints                         |
| 10     | 10.2     | Reporting dashboards, charts, rankings (Vue)                                            |
| 11     | 11.1     | Security middleware stack (headers, rate limits, file guard)                            |
| 11     | 11.2     | Immutable audit logging system                                                          |
| 10     | 10.3     | System admin portal: users, audit, settings (Vue)                                       |
| 12     | 12.1     | Laravel Echo channel wiring, private channel auth                                       |
| 12     | 12.2     | Shared UI components, global error handling, accessibility                              |
| 13     | 13.1     | Dockerfiles (backend php:8.4-cli, frontend multi-stage), QA seeders, CI pipelines       |
| 13     | 13.2     | Production health-check artisan command                                                 |
| **13** | **13.1** | **ARTA working-day algorithm — verified with PHPUnit tests**                            |
| **13** | **13.2** | **Secure pre-signed MinIO downloads + authorization tests**                             |
| **13** | **13.3** | **ClamAV virus scanning integration + Docker service**                                  |
| **13** | **13.4** | **Office performance score real-time recalculation + live dashboard**                   |
| **13** | **13.5** | **Evaluation template manager + service assignment UI (Vue)**                           |
| **13** | **13.6** | **API-wide pagination, sorting & filter standardization**                               |
| **13** | **13.7** | **Mobile-responsive audit & fixes across all pages (Vue)**                              |
| **13** | **13.8** | **End-to-end feature test suite (full system verification)**                            |

---

## System Coverage Checklist

| Implementation Plan Section                                       | Covered By     | Status |
| ----------------------------------------------------------------- | -------------- | ------ |
| System Architecture (Laravel 12/PHP 8.4/Vue 3/MSSQL/MinIO/Reverb) | 0.1, 0.2       | ✅     |
| Split-Repo Docker Architecture (backend + frontend + deploy)      | 13.1           | ✅     |
| QA Demo Users + Non-OAuth Local Login                             | 1.1, 1.2, 13.1 | ✅     |
| User Types & Roles                                                | 1.1, 2.1       | ✅     |
| Google OAuth + Sanctum                                            | 1.1, 1.2       | ✅     |
| Account Statuses (active/warning/suspended/disabled)              | 1.1, 8.1, 14.1 | ✅     |
| Office Management                                                 | 2.2, 2.4       | ✅     |
| Office Schedule Management                                        | 2.2, 2.4, 14.2 | ✅     |
| Service Management + ARTA Classification                          | 2.3, 2.4       | ✅     |
| Required Documents per Service                                    | 2.3, 3.4       | ✅     |
| Single Active Ticket Rule                                         | 3.2, 14.9      | ✅     |
| Ticket Creation Flow (4 steps)                                    | 3.2, 3.4       | ✅     |
| Full Ticket Lifecycle (8 statuses)                                | 3.1, 3.3, 14.9 | ✅     |
| Ticket Assignment & Reassignment                                  | 4.1, 4.3       | ✅     |
| Ticket Transfer System                                            | 4.2, 4.3       | ✅     |
| Ticket Tracking & Activity Feed                                   | 3.5, 11.2      | ✅     |
| Discussion (comments + attachments)                               | 5.1, 5.3       | ✅     |
| File Type & Size Validation                                       | 11.1, 14.3     | ✅     |
| Secure File Downloads                                             | 14.3           | ✅     |
| Virus Scanning (ClamAV)                                           | 14.4           | ✅     |
| Client Cancellation                                               | 5.2            | ✅     |
| Office Cancellation + Flags                                       | 5.2            | ✅     |
| Evaluation Template Management (7 question types)                 | 6.1, 14.6      | ✅     |
| Evaluation Template → Service Assignment                          | 14.6           | ✅     |
| Mandatory Evaluation Gate                                         | 6.1, 6.2       | ✅     |
| ARTA Compliance (3/7/20 days)                                     | 7.1, 14.2      | ✅     |
| ARTA Warning (80%) & Breach (100%)                                | 7.1, 14.2      | ✅     |
| ARTA Dashboard                                                    | 7.2            | ✅     |
| Real-Time Notifications (9 types)                                 | 8.1, 8.2       | ✅     |
| Notification Bell + Center + Toast                                | 9.2            | ✅     |
| Office Reports                                                    | 10.1, 10.2     | ✅     |
| Staff Reports                                                     | 10.1, 10.2     | ✅     |
| Service Reports                                                   | 10.1           | ✅     |
| Evaluation Reports                                                | 10.1, 10.2     | ✅     |
| University Dashboard                                              | 10.1, 10.2     | ✅     |
| Office Performance Score (formula)                                | 10.1, 14.5     | ✅     |
| Performance Score Real-Time Update                                | 14.5           | ✅     |
| RBAC (4 roles, all scopes)                                        | 11.1, 18.2     | ✅     |
| Full Middleware Stack (12 middleware)                             | 11.1           | ✅     |
| Rate Limiting (4 endpoints)                                       | 11.1, 14.7     | ✅     |
| Immutable Audit Logging                                           | 11.2           | ✅     |
| Audit Log Viewer (admin)                                          | 11.3           | ✅     |
| API Pagination & Filtering                                        | 14.7           | ✅     |
| Mobile Responsiveness                                             | 14.8           | ✅     |
| End-to-End Test Coverage                                          | 14.9           | ✅     |
| Docker + CI Deployment                                            | 13.1           | ✅     |
| Production Health Check                                           | 13.2           | ✅     |

---

_USM Agapay Vibecoding Prompt Guide — V3.0 — Based on Implementation Plan V6.0 + Docker Setup Guide — Split-Repo Architecture — Complete Coverage_

office admin should be allowed to chat to ticket assigned to their office, fix the backend and frontend
