# USM Agapay — Implementation Plan V6.0

**University Service Management Agapay System**

| Field            | Detail                                              |
| ---------------- | --------------------------------------------------- |
| Client           | University of Southern Mindanao                     |
| Platform Type    | University-wide Service Request & Ticket Management |
| Document Version | V6.0 — Final                                        |
| Classification   | Internal Use                                        |

---

## Table of Contents

**Part 1 — Project Foundation & Architecture**

1. [Project Information](#1-project-information)
2. [Project Objectives](#2-project-objectives)
3. [System Architecture](#3-system-architecture)
4. [User Types & Roles](#4-user-types-and-roles)
5. [Authentication & Account Management](#5-authentication-and-account-management)
6. [Office & Service Management](#6-office-and-service-management)
7. [Ticket Creation Rules](#7-ticket-creation-rules)
8. [Ticket Lifecycle](#8-ticket-lifecycle)

**Part 2 — Ticket Operations & Compliance**

9. [Ticket Assignment System](#9-ticket-assignment-system)
10. [Ticket Transfer System](#10-ticket-transfer-system)
11. [Ticket Tracking & Discussion](#11-ticket-tracking-and-discussion-system)
12. [Cancellation Policy](#12-cancellation-policy)
13. [Evaluation System](#13-evaluation-system)
14. [ARTA Compliance System](#14-arta-compliance-system)
15. [Real-Time Notifications](#15-real-time-notification-system)
16. [Reporting & Analytics](#16-reporting-and-analytics)

**Part 3 — Security, Database & Deployment**

17. [Security Architecture & RBAC](#17-security-architecture-and-authorization-model)
18. [Middleware & Rate Limiting](#18-application-middleware-and-rate-limiting)
19. [Audit Logging](#19-audit-logging)
20. [Database Architecture](#20-database-architecture)
21. [API Modules](#21-api-modules)
22. [Frontend Modules](#22-frontend-modules)
23. [Deployment & Operations](#23-deployment-architecture-and-operations)
24. [Non-Functional Requirements](#24-non-functional-requirements)
25. [Success Criteria](#25-success-criteria)

---

## PART 1 — Project Foundation, Architecture, Roles, Offices, Services, and Ticket Lifecycle

---

## 1. Project Information

| Field        | Detail                                                         |
| ------------ | -------------------------------------------------------------- |
| Project Name | USM Agapay                                                     |
| Full Name    | University Service Management Agapay System                    |
| Project Type | University-wide Service Request and Ticket Management Platform |
| Client       | University of Southern Mindanao                                |

**System Purpose**

USM Agapay serves as the official centralized service request platform for all university stakeholders. The system enables clients to submit service requests, track progress, communicate with university offices, evaluate services, and receive real-time updates. The platform replaces fragmented request processes and improves accountability, transparency, ARTA compliance, and operational efficiency.

---

## 2. Project Objectives

| Objective              | Description                                                       |
| ---------------------- | ----------------------------------------------------------------- |
| Service Centralization | Provide a single portal for all university service requests.      |
| Transparency           | Allow clients to track requests from submission until completion. |
| Accountability         | Record every action performed by university personnel.            |
| ARTA Compliance        | Monitor deadlines and service performance.                        |
| Performance Monitoring | Measure office and staff productivity.                            |
| Service Improvement    | Collect feedback through mandatory evaluations.                   |
| Security               | Prevent abuse, duplicate accounts, and unauthorized access.       |

---

## 3. System Architecture

| Layer                | Technology                                                        |
| -------------------- | ----------------------------------------------------------------- |
| Backend              | Laravel 13 API, PHP 8.3+                                          |
| Frontend             | Vue 3, Composition API, Pinia, Vue Router, Axios, TailwindCSS     |
| Database             | Microsoft SQL Server                                              |
| Authentication       | Google OAuth, Laravel Sanctum                                     |
| Real-Time            | Laravel Reverb, Laravel Echo, WebSockets                          |
| File Storage         | MinIO (S3-Compatible Storage)                                     |
| Queue                | Database Queue Driver                                             |
| Architecture Pattern | REST API, Single Page Application, Modular / Domain-Driven Design |

---

## 4. User Types and Roles

### 4.1 User Types

| User Type | Requirements   |
| --------- | -------------- |
| Client    | Google Account |

### 4.2 User Roles

**Client**

- Create, view, track, and cancel own tickets
- Upload attachments and add comments
- Submit evaluations

**Service Staff**

- View and accept assigned office tickets
- Process and resolve tickets
- Communicate with clients via threads
- View personal performance reports

**Office Admin**

- Manage office profile, schedules, services, and staff
- Assign, reassign, transfer, and escalate tickets
- View office, staff, evaluation, ARTA, and flag reports
- Cannot create or modify evaluation templates

**System Administrator**

- Full user, office, and evaluation template management
- System configuration (ARTA, security settings)
- Access to audit logs, security events, and system reports

---

## 5. Authentication and Account Management

All users authenticate exclusively via Google OAuth. Account registration is tied to the user's Google account.

| Item                  | Detail                                     |
| --------------------- | ------------------------------------------ |
| Authentication Method | Google OAuth + Laravel Sanctum             |
| Client Registration   | Google Account                             |
| Account Statuses      | Active \| Warning \| Suspended \| Disabled |

---

## 6. Office and Service Management

### 6.1 Office Management

Offices represent the operational units of the university that provide services. Examples include: Registrar, Accounting, Cashier, ICT, Library, Human Resource, Guidance, and Student Affairs.

| Field      | Detail                                                        |
| ---------- | ------------------------------------------------------------- |
| Fields     | Office Name, Office Code, Description, Active Status          |
| Managed By | Office Admin (own office), System Administrator (all offices) |

### 6.2 Service Management

Every service belongs to exactly one office. Users select services when submitting requests; the system automatically determines the responsible office.

| Field               | Description                                         |
| ------------------- | --------------------------------------------------- |
| Service Name        | Display name of the service                         |
| Description         | Detailed description of the service                 |
| Office              | Parent office (auto-resolved; not selected by user) |
| Priority Level      | Determines processing urgency                       |
| ARTA Classification | Simple / Complex / Highly Technical                 |
| Evaluation Template | Assigned feedback template                          |
| Required Documents  | List of documents clients must submit               |
| Active Status       | Enabled / Disabled                                  |

> **Service Examples:** Transcript Request (Registrar), Password Reset (ICT), Library Clearance (Library).

### 6.3 Office Schedule Management

Managed by the Office Admin. Schedules are used for ARTA calculations, due date calculations, and reporting.

| Fields                                    |
| ----------------------------------------- |
| Day, Open Time, Close Time, Closed Status |

---

## 7. Ticket Creation Rules

### 7.1 Single Active Ticket Rule

A user may only have one ticket in the system at a time. The user cannot create a new ticket while an existing ticket is in any of the following statuses:

- Submitted
- Open
- In Progress
- Resolved
- Waiting for Evaluation

> **Ticket Creation Restriction Notice**
>
> _You currently have an active ticket in the system. Please wait for the ticket to be completed and submit the required evaluation before creating a new ticket. The submit button will be disabled until your current ticket is fully closed._

### 7.2 Ticket Creation Flow

1. **Step 1** — Select Service
2. **Step 2** — Enter Details
3. **Step 3** — Attach Files
4. **Step 4** — Submit Ticket

→ System automatically routes to responsible office

---

## 8. Ticket Lifecycle

### 8.1 Standard Workflow

1. Submitted
2. Open
3. In Progress
4. Resolved
5. Waiting for Evaluation
6. Closed

### 8.2 Alternative Paths

- Cancelled by Client
- Cancelled by Office
- Transferred to Another Service

---

## PART 2 — Ticket Operations, Evaluation System, ARTA Compliance, Notifications, and Reporting

---

## 9. Ticket Assignment System

The assignment system distributes tickets to Service Staff within the responsible office. Only Office Admins can assign or reassign tickets.

| Field                    | Detail                                                                                    |
| ------------------------ | ----------------------------------------------------------------------------------------- |
| Assignment Data Captured | Assigned Staff, Assigned By, Assigned At, Last Reassigned At                              |
| Reassignment Triggers    | Staff unavailability, excessive workload, specialized knowledge required, staff departure |
| Audit Requirement        | All assignment and reassignment actions must be permanently recorded in the audit trail   |

---

## 10. Ticket Transfer System

Transfers route tickets that were submitted under the wrong service. Only Office Admins may initiate transfers.

**Transfer Flow:**

1. Wrong Service Selected by Client
2. Office Admin Initiates Transfer
3. Select Destination Service
4. Destination Office Resolved Automatically
5. Transfer Completed — Client Notified

| Field                  | Detail                                                                                                                                                  |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Transfer Rules         | Destination must be an active service. Destination office is auto-derived. Transfer history is preserved permanently. Clients are notified immediately. |
| Transfer Data Captured | Origin Service, Origin Office, Destination Service, Destination Office, Transferred By, Transferred At                                                  |

---

## 11. Ticket Tracking and Discussion System

### 11.1 Tracking System

Provides complete visibility into ticket movement for all stakeholders.

| Field                    | Detail                                                                                                          |
| ------------------------ | --------------------------------------------------------------------------------------------------------------- |
| Tracking Information     | Current Status, Current Office, Current Service, Assigned Staff, Submission Date, Last Updated, Resolution Time |
| Activity Events Recorded | Created, Assigned, Commented, Transferred, Status Changed, Resolved, Cancelled, Evaluation Submitted            |

### 11.2 Discussion System

Allows structured communication between clients and staff within the context of a ticket.

| Field              | Detail                                                         |
| ------------------ | -------------------------------------------------------------- |
| Features           | Comments, Attachments, Chronological Timeline, Read Indicators |
| Participants       | Client, Assigned Service Staff, Office Admin                   |
| Allowed File Types | PDF, DOCX, XLSX, PNG, JPG, JPEG                                |
| Maximum File Size  | 10 MB per attachment                                           |

---

## 12. Cancellation Policy

| Type                | Who                         | Notes                                                                                                                                                  |
| ------------------- | --------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Client Cancellation | Client                      | Client may cancel their own ticket at any time. Status: Cancelled by Client.                                                                           |
| Office Cancellation | Office Staff / Office Admin | Requires a cancellation reason (e.g., Duplicate Request, Insufficient Information, Outside Office Scope, Request Withdrawn). Generates Office Flag +1. |

> Office cancellation flags affect the Office Performance Score and Office Rankings, and are included in Cancellation Analytics.

---

## 13. Evaluation System

### 13.1 Evaluation Template Management

Evaluation templates are managed exclusively by the System Administrator. The System Admin Portal features a dynamic **Template Form Builder** that allows administrators to dynamically construct custom evaluation templates by adding, configuring, and ordering various question types.

Once created, System Administrators assign these templates to specific **Offices** or **Services**. When office staff resolve a ticket belonging to that office/service, the system automatically prompts the client to fill out the exact evaluation template assigned to it.

| Question Type    | Description                                                     |
| ---------------- | --------------------------------------------------------------- |
| Five-Star Rating | Scale of 1 to 5 stars                                           |
| Likert Scale     | Strongly Agree / Agree / Neutral / Disagree / Strongly Disagree |
| Numeric Scale    | Scale of 1 to 10                                                |
| Yes / No         | Binary response                                                 |
| Multiple Choice  | Single selection from defined options                           |
| Multi-Select     | Multiple selections from defined options                        |
| Open Text        | Free-form feedback                                              |

### 13.2 Evaluation Workflow

Evaluation is mandatory before a client may create a subsequent ticket.

1. Ticket Resolved
2. Evaluation Required _(Ticket status: Evaluation Pending)_
3. Client Submits Evaluation
4. Ticket Closed
5. Client May Now Create a New Ticket

| Analytics Tracked                                                                          |
| ------------------------------------------------------------------------------------------ |
| Average Rating, Response Count, Completion Rate, Service Satisfaction, Office Satisfaction |

---

## 14. ARTA Compliance System

Monitors compliance with the Anti-Red Tape Act (ARTA) by tracking service deadlines and generating automated alerts. ARTA metrics and alerts are visible only to Service Staff, Office Admins, and System Administrators, and are hidden from Clients.

| Category                     | Working Days    |
| ---------------------------- | --------------- |
| Simple Transaction           | 3 Working Days  |
| Complex Transaction          | 7 Working Days  |
| Highly Technical Transaction | 20 Working Days |

| Metric / Threshold      | Description                                           | Action                        |
| ----------------------- | ----------------------------------------------------- | ----------------------------- |
| Start Date              | Date ticket enters processing                         | Baseline for ARTA countdown   |
| Due Date                | Calculated based on ARTA category and office schedule | Auto-calculated on assignment |
| Warning Threshold (80%) | 80% of allowed time consumed                          | Generate ARTA Warning         |
| Breach Threshold (100%) | 100% of allowed time consumed                         | Generate ARTA Breach          |

> The ARTA Dashboard displays: Compliance Rate, Warnings, Breaches, and Average Resolution Time.

---

## 15. Real-Time Notification System (Staff/Admin Only)

| Field              | Detail                                                                                                                                                    |
| ------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Technology         | Laravel Reverb, Laravel Echo, WebSockets                                                                                                                  |
| Notification Types | Ticket Created, Ticket Assigned, Ticket Commented, Ticket Transferred, Ticket Resolved, Ticket Cancelled, Evaluation Available, ARTA Warning, ARTA Breach |
| UI Components      | Notification Bell (header), Notification Center (unread/read history), Toast Notifications (instant display)                                              |
| Behavior           | All updates delivered in real-time without requiring page refresh                                                                                         |

---

## 16. Reporting and Analytics

| Report Type          | Metrics                                                                                                                     |
| -------------------- | --------------------------------------------------------------------------------------------------------------------------- |
| Office Reports       | Total Tickets, Open Tickets, Resolved Tickets, Cancelled Tickets, Flag Count, Flag Rate, ARTA Compliance, Performance Score |
| Staff Reports        | Assigned Tickets, Resolved Tickets, Average Resolution Time, Evaluation Ratings, Cancellation Count                         |
| Service Reports      | Ticket Volume, Resolution Time, Transfer Frequency, Evaluation Ratings                                                      |
| Evaluation Reports   | Completion Rate, Average Satisfaction, Highest/Lowest Rated Service, Most Common Feedback                                   |
| University Dashboard | Total Tickets, Office Rankings, Service Rankings, ARTA Rankings, System Activity                                            |

---

## PART 3 — Security, Database Architecture, API Modules, Deployment, Operations, and Production Readiness

---

## 17. Security Architecture and Authorization Model

### 18.1 Security Objectives

- Protect user accounts and personal data
- Prevent unauthorized access to resources
- Prevent abusive behavior
- Protect uploaded files from malicious content
- Restrict ticket information to authorized parties
- Maintain complete auditability of all actions
- Ensure data integrity throughout the system

### 18.2 Role-Based Access Control (RBAC)

| Role                 | Access Scope                                                                 |
| -------------------- | ---------------------------------------------------------------------------- |
| Client               | Own profile, own tickets, own evaluations                                    |
| Service Staff        | Assigned tickets, office tickets, office notifications, personal reports     |
| Office Admin         | Own office data, staff, services, and reports                                |
| System Administrator | Entire system — all users, offices, evaluations, configurations, and reports |

---

## 18. Application Middleware and Rate Limiting

### 19.1 Middleware Stack

| Middleware       | Description                                                  |
| ---------------- | ------------------------------------------------------------ |
| `auth:sanctum`   | Protects all authenticated routes                            |
| `account.status` | Validates account is Active, Warning, Suspended, or Disabled |
| `role`           | Verifies role-based permissions for each request             |
| `office.access`  | Ensures office users access only their own office resources  |
| `ticket.owner`   | Ensures clients can only access their own tickets            |

| `evaluation.completed` | Blocks ticket creation if a previous evaluation is pending |
| `secure.upload` | Validates file uploads (type, size, content) |
| `arta.monitor` | Monitors ARTA deadlines and triggers alerts |
| `audit.log` | Automatically records critical actions |
| `secure.headers` | Applies CSP, X-Frame-Options, Referrer Policy, X-Content-Type-Options |
| `activity.monitor` | Detects failed logins and abnormal activity |

### 19.2 Rate Limiting

| Endpoint        | Limit                   |
| --------------- | ----------------------- |
| Login           | 10 Requests / Minute    |
| Ticket Creation | 5 Requests / 10 Minutes |
| Comments        | 20 Requests / Minute    |
| API (per user)  | 100 Requests / Minute   |

### 19.4 Notifications

| Feature      | Details                                                                                                                                                                              |
| ------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| API Endpoint | `GET /api/notifications` – returns list of notifications for the authenticated user.                                                                                                 |
| Store        | Pinia store `useNotificationsStore` manages `items`, `unreadCount`, `loading`, `error` and provides actions `fetchNotifications`, `markAsRead`, `markAllAsRead`, `pushNotification`. |
| UI Component | `NotificationsView.vue` displays notifications, shows unread count, loading state, error handling, and allows marking individual or all notifications as read.                       |
| Real‑time    | WebSocket pushes new notifications via `pushNotification` action.                                                                                                                    |
| Security     | Requests include CSRF token (Sanctum) and Bearer token; 401 responses trigger logout.                                                                                                |

---

### 19.3 File Security

| Field               | Detail                                                           |
| ------------------- | ---------------------------------------------------------------- |
| Allowed File Types  | PDF, DOCX, XLSX, PNG, JPG, JPEG                                  |
| Blocked File Types  | EXE, BAT, CMD, PHP, JS, SH, APK and other executable formats     |
| Maximum Upload Size | 10 MB per file                                                   |
| Virus Scanning      | Recommended for production (ClamAV or equivalent cloud scanning) |

---

## 19. Audit Logging

A permanent, tamper-proof record of all significant system activities is maintained for security and accountability.

**Events Logged:**

- Login and Logout
- User Creation and Role Assignment
- Ticket Creation, Assignment, Transfer, Resolution, and Cancellation
- Evaluation Submission
- Account Suspension and Disablement
- Service and Office Updates

| Field           | Detail                                                                       |
| --------------- | ---------------------------------------------------------------------------- |
| Fields Captured | User, Role, Action, Affected Resource, Timestamp, IP Address, User Agent     |
| Immutability    | Audit logs cannot be edited or deleted except by direct database maintenance |

---

## 20. Database Architecture

### 21.1 Domain Tables

| Domain             | Tables                                                                                                            |
| ------------------ | ----------------------------------------------------------------------------------------------------------------- |
| Identity & Access  | `users`, `roles`, `permissions`, `user_roles`                                                                     |
| Office Management  | `offices`, `office_schedules`, `office_staff`                                                                     |
| Service Management | `services`                                                                                                        |
| Ticketing          | `tickets`, `ticket_assignments`, `ticket_comments`, `ticket_attachments`, `ticket_transfers`, `ticket_activities` |
| Evaluations        | `evaluation_templates`, `evaluation_questions`, `evaluation_responses`, `ticket_evaluations`                      |
| Notifications      | `notifications`                                                                                                   |
| Reporting          | `report_snapshots`                                                                                                |
| ARTA               | `arta_metrics`                                                                                                    |

| Audit Logging | `audit_logs` |

### 21.2 Key Relationships

| Relationship                  | Description                                                               |
| ----------------------------- | ------------------------------------------------------------------------- |
| Office → Services             | One-to-Many. Each office owns multiple services.                          |
| Office → Staff                | One-to-Many. Each office has multiple staff members.                      |
| Service → Evaluation Template | Many-to-One. Multiple services may share a single template.               |
| User → Tickets                | One-to-Many historically, but only one active ticket permitted at a time. |

---

## 21. API Modules

| Module                     | Responsibilities                                  |
| -------------------------- | ------------------------------------------------- |
| Authentication Module      | Google OAuth, Login, Logout, Token Management     |
| User Module                | Profile, Account Status, Role Information         |
| Office Module              | Office Management, Schedules, Staff               |
| Service Module             | Services, Requirements, Service Configuration     |
| Ticket Module              | Create, View, Update, Cancel, Resolve Tickets     |
| Assignment Module          | Assign, Reassign, View Assignment History         |
| Transfer Module            | Transfer Ticket, Transfer Tracking                |
| Discussion Module          | Comments, Attachments, Timeline                   |
| Evaluation Module          | Evaluation Submission, Evaluation Reports         |
| Evaluation Template Module | Template Creation, Template Assignment            |
| Notification Module        | Real-Time Notifications, Notification History     |
| Reporting Module           | Office Reports, Staff Reports, University Reports |
| ARTA Module                | Compliance Monitoring, Warnings, Breaches         |
| Audit Module               | Audit Logs, Activity Review                       |

---

## 22. Frontend Modules

| Portal               | Pages / Features                                                                                         |
| -------------------- | -------------------------------------------------------------------------------------------------------- |
| Client Portal        | Dashboard, Create Ticket, My Tickets, Evaluations, Profile                                               |
| Service Staff Portal | Assigned Tickets, Queue, Ticket Processing, Reports, Notifications                                       |
| Office Admin Portal  | Office Dashboard, Staff Management, Service Management, Schedules, Reports, Ticket Assignment, Transfers |
| System Admin Portal  | Users, Offices, Templates, System Reports, Security, Audit Logs, Settings                                |

---

## 23. Deployment Architecture and Operations

### 24.1 Infrastructure Components

| Component          | Technology                                         |
| ------------------ | -------------------------------------------------- |
| Application Server | Laravel API                                        |
| Frontend Server    | Vue.js Single Page Application                     |
| Database Server    | Microsoft SQL Server                               |
| File Storage       | MinIO (S3-Compatible) or AWS S3 Compatible Storage |
| WebSocket Server   | Laravel Reverb                                     |

### 24.2 Backup and Recovery

| Field                     | Detail            |
| ------------------------- | ----------------- |
| Database Backup Frequency | Daily             |
| Database Backup Retention | 30 Days           |
| File Backup Frequency     | Daily             |
| File Backup Retention     | 30 Days           |
| Recovery Time Objective   | Less than 4 hours |

---

## 24. Non-Functional Requirements

### 25.1 Performance Targets

| Requirement              | Target                                                             |
| ------------------------ | ------------------------------------------------------------------ |
| Dashboard Load Time      | < 3 seconds                                                        |
| Ticket Creation Response | < 2 seconds                                                        |
| Notification Delivery    | < 5 seconds                                                        |
| System Availability      | 99%+ uptime                                                        |
| Scalability              | Supports 10,000+ users; future growth without architecture changes |

### 25.2 Production Readiness Checklist

- [ ] RBAC fully implemented
- [ ] All middleware implemented and tested
- [ ] Rate limiting enabled on all endpoints
- [ ] File validation and upload security enabled
- [ ] Audit logging enabled and verified
- [ ] Backup and monitoring configured
- [ ] Real-time notifications tested end-to-end
- [ ] ARTA rules configured and validated
- [ ] Office, Staff, and Client user acceptance testing completed
- [ ] Production deployment and user training completed
- [ ] Official system launch

---

## 25. Success Criteria

- Digitize all university service requests through a single platform
- Centralize service delivery across all university offices
- Enforce mandatory ticket evaluations before subsequent ticket creation
- Restrict all users to one active ticket at a time
- Improve and monitor ARTA compliance across all services
- Deliver real-time notifications to all stakeholders
- Generate comprehensive office and staff analytics

- Maintain complete, immutable audit trails for all system activities
- Improve institutional accountability and operational transparency
- Deliver an enterprise-grade user experience for all user roles
- Serve as the official University of Southern Mindanao service request platform

---

_USM Agapay Implementation Plan V6.0 — University of Southern Mindanao — End of Document_
_Classification: Internal Use_
