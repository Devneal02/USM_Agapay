# Part 1 — Project Overview

# 1. Introduction

## 1.1 Project Title

**USM Agapay**
University Service Management System

---

## 1.2 Project Description

USM Agapay is a centralized university service management platform designed to digitize and streamline the delivery of administrative services across the University of Southern Mindanao. The system provides a unified platform where students, faculty, staff, and university administrators can request, process, monitor, and evaluate university services.

The platform replaces fragmented manual workflows with an integrated ticket-based service management system capable of handling multiple university offices through a standardized workflow. Every service request is tracked from creation to completion, ensuring transparency, accountability, and improved service delivery.

USM Agapay also supports institutional compliance initiatives such as the Anti-Red Tape Authority (ARTA) by enforcing standardized workflows, maintaining complete audit trails, collecting client satisfaction evaluations, and generating operational and performance reports.

---

# 2. Project Objectives

The primary objectives of USM Agapay are to:

- Digitize university service requests.
- Centralize service management across all participating offices.
- Improve transparency throughout the service request lifecycle.
- Reduce processing time through standardized workflows.
- Enable efficient ticket assignment and monitoring.
- Provide role-based and permission-based access control.
- Support performance evaluation through client feedback.
- Generate analytical reports for operational decision-making.
- Maintain complete audit logs for accountability.
- Support ARTA compliance requirements.
- Provide secure, scalable, and maintainable system architecture.

---

# 3. Project Scope

The system covers the complete lifecycle of university service requests, beginning from ticket creation by clients until evaluation after service completion.

The project includes the following major functional modules:

- Authentication and User Management
- Roles and Permission Management
- Office Management
- Service Management
- Office Staff Management
- Ticket Management
- Ticket Assignment and Transfer
- Client Evaluations
- Notifications
- Reports and Analytics
- Dashboard
- FAQ Management
- ARTA Configuration
- Audit Logs
- System Settings

The project also includes deployment infrastructure using Docker containers hosted on an Ubuntu Server and securely administered through Tailscale.

---

# 4. System Overview

USM Agapay follows a centralized service management architecture where every participating university office manages its own services while sharing a unified ticketing platform.

Instead of operating independent systems per office, all offices utilize the same application while permissions determine which modules, pages, actions, and data are accessible to each user.

The system consists of four primary operational domains:

- Client Portal
- Service Processing
- Administrative Management
- System Administration

All activities performed within the application are logged for auditing purposes and protected through a permission-driven authorization model.

---

# 5. User Roles

USM Agapay defines four primary user roles.

Roles exist primarily as permission templates that provide default access during user creation. After assignment, permissions may be customized independently without changing the user's role.

## 5.1 Client

Clients are end-users who request university services.

Primary responsibilities include:

- Creating service requests
- Monitoring ticket progress
- Receiving notifications
- Viewing ticket history
- Submitting service evaluations

---

## 5.2 Service Staff

Service Staff members process tickets assigned to them within their respective offices.

Primary responsibilities include:

- Viewing assigned tickets
- Processing requests
- Updating ticket progress
- Managing attachments
- Communicating through ticket comments
- Completing assigned services

---

## 5.3 Office Administrator

Office Administrators oversee the operational management of a specific university office.

Primary responsibilities include:

- Managing office queues
- Assigning tickets to staff
- Monitoring workloads
- Managing office services
- Viewing office performance
- Managing office schedules

---

## 5.4 System Administrator

System Administrators manage the entire application.

Primary responsibilities include:

- Managing users
- Managing roles
- Managing permissions
- Creating offices
- Configuring services
- Monitoring system activity
- Managing reports
- Configuring system settings
- Maintaining overall system security

---

# 6. Permission-First Authorization Architecture

## 6.1 Overview

USM Agapay adopts a Permission-First Authorization Model.

Instead of roles directly controlling application behavior, permissions become the single source of truth for user authorization.

Roles only provide default permission templates during user onboarding.

Once a user account has been created, every accessible feature within the application is determined exclusively by the permissions assigned to that user.

This architecture provides significantly greater flexibility by allowing individual permissions to be customized without creating additional roles.

---

## 6.2 Authorization Flow

```
Role

↓

Assign Default Permission Template

↓

User Account

↓

Assigned Permissions

↓

Application Interface

↓

Backend Authorization
```

---

## 6.3 Authorization Principles

The authorization model follows the following principles:

- Roles provide default permission templates.
- Permissions determine system behavior.
- Every visible interface component is permission-aware.
- Backend authorization always validates permissions.
- Frontend authorization never relies solely on role checks.
- Permissions may be granted or revoked without changing the assigned role.

---

# 7. Navigation Architecture

USM Agapay utilizes a dynamic navigation system generated entirely from user permissions.

Instead of hardcoding menus based on roles, every navigation item specifies the permission required for visibility.

If the required permission is removed, the corresponding navigation item automatically disappears from the user interface.

The sidebar, mobile navigation, dashboard widgets, management modules, reports, and administrative pages all follow this permission-driven rendering model.

Navigation is therefore dynamically assembled at runtime based on the authenticated user's permission set.

---

## 7.1 Sidebar Generation

Sidebar generation follows the following workflow:

```
User Login

↓

Retrieve User Permissions

↓

Filter Navigation Configuration

↓

Render Accessible Navigation Items
```

No navigation item may be rendered without its required permission.

---

## 7.2 User Interface Authorization

Beyond navigation, permissions also determine the visibility of:

- Dashboard widgets
- Buttons
- Forms
- CRUD operations
- Reports
- Tables
- Tabs
- Administrative modules
- System actions

Every user interface component is permission-aware and dynamically rendered according to the authenticated user's assigned permissions.

---

## 7.3 Backend Enforcement

Although the frontend hides inaccessible features, backend authorization remains the authoritative security layer.

Every route, API endpoint, controller action, and business operation validates permissions before execution.

This ensures that manually accessing URLs or invoking protected endpoints without sufficient permissions always results in authorization failure.

The frontend improves user experience, while backend authorization guarantees system security.

---

# Part 2 — Identity and Access Management

# 8. Authentication

## 8.1 Overview

Authentication is the process of verifying the identity of users before granting access to the USM Agapay system.

The system uses Laravel's authentication mechanisms with Laravel Sanctum for authenticated API requests. Only authenticated users are permitted to access protected modules, while authorization is enforced through the permission-based access control system.

Authentication is responsible only for identifying users. It does not determine what users can access. Access control is handled separately through permissions.

---

## 8.2 Authentication Features

The authentication module provides the following capabilities:

- User login
- User logout
- Session management
- Password hashing
- Password reset
- Remember Me functionality (optional)
- Authentication middleware
- Token-based authentication for APIs
- Unauthorized access protection

---

## 8.3 Login Workflow

```
User enters credentials
        │
        ▼
Validate email and password
        │
        ▼
Authenticate user
        │
        ▼
Retrieve assigned permissions
        │
        ▼
Generate authenticated session/token
        │
        ▼
Redirect to Dashboard
```

---

## 8.4 Session Management

Authenticated sessions remain active until:

- The user logs out.
- The session expires.
- The account is disabled.
- The authentication token is revoked.

All protected routes require an authenticated session.

---

# 9. User Management

## 9.1 Overview

The User Management module allows System Administrators to manage all user accounts within the system.

Each user belongs to one or more university offices and is assigned a role that provides an initial permission template.

Permissions may later be customized independently without changing the assigned role.

---

## 9.2 User Information

Each user contains the following information:

- Employee ID / Student ID
- Full Name
- Email Address
- Contact Number
- Office Assignment
- Role
- Status
- Profile Picture (optional)

---

## 9.3 User Status

User accounts may have one of the following statuses:

- Active
- Inactive
- Suspended

Inactive or suspended users cannot authenticate.

---

## 9.4 User Operations

System Administrators can:

- Create users
- View users
- Update user information
- Reset passwords
- Activate users
- Deactivate users
- Assign offices
- Assign roles
- Assign permissions
- Remove permissions
- Delete users (optional or soft delete)

---

## 9.5 Office Assignment

Users may belong to one office or multiple offices depending on institutional policy.

Office assignments determine operational responsibility but do not grant permissions automatically.

---

# 10. Role Management

## 10.1 Overview

Roles serve as predefined permission templates.

Roles simplify onboarding by automatically assigning a default set of permissions during user creation.

Roles do not directly determine application behavior after login.

---

## 10.2 Default Roles

The system provides four default roles:

- Client
- Service Staff
- Office Administrator
- System Administrator

Additional roles may be created if future organizational requirements demand them.

---

## 10.3 Role Responsibilities

Each role defines:

- Default permissions
- Default page access
- Default operational capabilities

These defaults may be customized per user.

---

## 10.4 Role Operations

Authorized administrators may:

- Create roles
- Edit roles
- Delete roles
- Duplicate roles
- Assign permissions to roles
- Remove permissions from roles
- View users assigned to a role

---

## 10.5 Role Assignment Workflow

```
Create User
      │
      ▼
Select Role
      │
      ▼
Assign Default Permission Set
      │
      ▼
Customize Permissions (Optional)
      │
      ▼
Save User
```

---

# 11. Permission Management

## 11.1 Overview

Permissions are the fundamental authorization mechanism of the system.

Every page, feature, operation, widget, report, and system action is protected by one or more permissions.

Permissions determine what users can see and what actions they are allowed to perform.

---

## 11.2 Permission Categories

Permissions are grouped into logical categories.

Examples include:

- Page Access
- User Management
- Role Management
- Office Management
- Service Management
- Ticket Management
- Reports
- Dashboard
- Evaluations
- Notifications
- FAQ
- ARTA
- Audit Logs
- System Settings

---

## 11.3 Permission Naming Convention

Permissions follow a consistent naming convention.

Examples:

```
access_users_page

users.view
users.create
users.update
users.delete

tickets.assign

reports.export

dashboard.performance.view
```

This naming convention improves readability and maintainability.

---

## 11.4 Permission Assignment

Permissions may be assigned:

- Through a role template
- Directly to a user

Direct user permissions override role defaults where applicable.

---

## 11.5 Permission Synchronization

Whenever permissions are modified:

- User authorization is refreshed.
- Navigation updates automatically.
- Dashboard widgets update automatically.
- Hidden actions disappear.
- Newly granted capabilities become immediately available.

No application restart is required.

---

## 11.6 Permission Scope

Permissions control access to:

### Pages

Example:

- Users
- Offices
- Services
- Reports

---

### CRUD Operations

Example:

```
users.create

users.update

tickets.assign

services.delete
```

---

### Dashboard Widgets

Example:

```
dashboard.pending.view

dashboard.performance.view
```

---

### Reports

Example:

```
reports.export

reports.performance.office
```

---

### Administrative Functions

Example:

- System Settings
- Audit Logs
- ARTA Configuration

---

# 12. Authorization Workflow

## 12.1 Authorization Process

Every protected request follows the same authorization workflow.

```
Authenticated User
        │
        ▼
Retrieve Permissions
        │
        ▼
Request Resource
        │
        ▼
Permission Validation
        │
        ▼
Authorized?
        │
 ┌──────┴──────┐
 │             │
Yes            No
 │             │
 ▼             ▼
Allow       Return 403
```

---

## 12.2 Frontend Authorization

The frontend dynamically renders components according to user permissions.

Examples include:

- Sidebar menus
- Dashboard widgets
- Action buttons
- CRUD operations
- Reports
- Administrative modules

The frontend improves user experience by hiding inaccessible features.

---

## 12.3 Backend Authorization

Backend authorization remains the authoritative security layer.

Every API endpoint validates permissions regardless of frontend visibility.

Attempts to bypass the user interface by manually accessing protected routes result in an HTTP 403 Forbidden response.

---

## 12.4 Permission-Driven User Experience

After authentication:

- Navigation is generated from permissions.
- Dashboard widgets are assembled dynamically.
- Buttons appear only when permitted.
- Forms enable only authorized operations.
- Reports become available according to assigned permissions.

This ensures that the user interface always reflects the authenticated user's current permission set.

---

# Part 3 — Organizational Management

# 13. Office Management

## 13.1 Overview

The Office Management module allows System Administrators to create, configure, and maintain all university offices that participate in the USM Agapay platform.

An office represents an organizational unit responsible for providing one or more university services.

Examples include:

- Registrar's Office
- Accounting Office
- Cashier's Office
- Admissions Office
- College of Computing
- Human Resource Management Office

Each office serves as the primary organizational container for services, staff members, ticket queues, schedules, and operational reports.

---

## 13.2 Office Information

Each office contains the following information:

- Office Name
- Office Code
- Description
- Physical Location
- Contact Information
- Office Status
- Office Logo (Optional)
- Office Head (Optional)

---

## 13.3 Office Status

An office may have one of the following statuses:

- Active
- Inactive
- Archived

Inactive offices cannot accept new service requests.

Archived offices remain available for historical reporting but are hidden from normal operations.

---

## 13.4 Office Operations

Authorized users may:

- Create Office
- View Office
- Update Office Information
- Archive Office
- Restore Office
- Activate Office
- Deactivate Office
- View Office Dashboard

All operations require the corresponding permissions.

---

# 14. Service Management

## 14.1 Overview

Services define the individual transactions offered by an office.

Every service belongs to exactly one office.

Examples include:

Registrar

- Transcript Request
- Certificate of Enrollment
- Good Moral Certificate

Accounting

- Statement of Account
- Payment Verification

Admissions

- Admission Application
- Document Verification

Services are the entry point for ticket creation.

---

## 14.2 Service Information

Each service contains:

- Service Name
- Description
- Office Assignment
- Estimated Processing Time
- Service Status
- Evaluation Template
- Requirements
- Service Instructions

---

## 14.3 Service Status

Services may be:

- Active
- Inactive
- Archived

Only active services may be selected during ticket creation.

---

## 14.4 Service Operations

Authorized users may:

- Create Service
- View Service
- Update Service
- Archive Service
- Restore Service
- Assign Evaluation Template
- Configure Processing Time

---

## 14.5 Service Workflow

```
Office

↓

Service

↓

Client creates Ticket

↓

Ticket enters Office Queue
```

Each service inherits its office assignment.

---

# 15. Office Staff Management

## 15.1 Overview

Office Staff Management assigns users to offices responsible for processing service requests.

Office membership determines where users perform operational work.

Permissions determine what those users can actually do.

---

## 15.2 Staff Assignment

System Administrators may assign users to one or more offices.

Each assignment includes:

- User
- Office
- Position (Optional)
- Assignment Date
- Status

---

## 15.3 Staff Operations

Authorized users may:

- Assign Staff
- Remove Staff
- Transfer Staff
- View Office Staff
- Activate Assignment
- Deactivate Assignment

---

## 15.4 Multiple Office Assignment

If university policy permits, a user may belong to multiple offices.

Example:

John Doe

- Registrar
- Admissions

The system filters tickets based on the office currently being accessed.

---

# 16. Office-Service Relationship

The relationship between offices and services is one-to-many.

```
Office

│

├── Service A

├── Service B

├── Service C
```

A service cannot exist without an office.

Deleting an office does not delete its services.

Instead, the office must first be archived or reassigned.

---

# 17. Office-Staff Relationship

An office may contain multiple staff members.

```
Office

│

├── Office Administrator

├── Service Staff

├── Service Staff

├── Service Staff
```

Users may hold different permission sets even if assigned to the same office.

Permissions determine available functionality.

---

# 18. Office-Service-Staff Workflow

The organizational workflow follows this sequence:

```
Create Office

↓

Create Services

↓

Assign Staff

↓

Assign Role

↓

Apply Default Permissions

↓

Customize Permissions

↓

Office Ready for Operation
```

---

## 18.1 Office Creation

A System Administrator creates an office by providing its organizational information.

The office initially contains no services or staff.

---

## 18.2 Service Registration

Services are registered under the office.

Each service defines the type of requests accepted by that office.

---

## 18.3 Staff Assignment

Users are assigned to the office.

At this stage, they become operational members of the office but cannot perform actions until permissions are assigned.

---

## 18.4 Role Assignment

A default role is assigned.

The role automatically grants a predefined permission template.

---

## 18.5 Permission Customization

After the default permissions are applied, System Administrators may:

- Grant additional permissions
- Remove permissions
- Override default capabilities

without changing the user's role.

---

## 18.6 Operational Readiness

An office becomes fully operational once:

- The office is active.
- At least one service exists.
- Staff members are assigned.
- Permissions have been configured.

Only then can the office receive and process tickets.

---

# 19. Permission Integration

Every organizational module is protected through permissions.

Examples include:

Office Management

```
access_offices_page

offices.view

offices.create

offices.update

offices.delete
```

Service Management

```
access_services_page

services.view

services.create

services.update

services.delete
```

Office Staff

```
offices.staff.view

offices.staff.assign

offices.staff.update

offices.staff.remove
```

Only authorized users may perform these operations.

---

# 20. Organizational Data Flow

The organizational hierarchy is represented as follows:

```
University

│

├── Office

│      │

│      ├── Services

│      │

│      ├── Staff

│      │

│      └── Tickets

│

└── Reports
```

This hierarchy forms the foundation of the ticket routing and processing workflow implemented in the succeeding sections.

---

# Part 4 — Ticket Management

# 21. Ticket Management

## 21.1 Overview

The Ticket Management module serves as the core operational component of USM Agapay. Every service request submitted by a client is represented as a ticket that progresses through a standardized workflow until completion.

Each ticket records the complete history of actions, assignments, transfers, comments, attachments, notifications, and evaluations, ensuring transparency, accountability, and traceability throughout its lifecycle.

---

## 21.2 Ticket Information

Each ticket contains the following information:

- Ticket Number
- Ticket Title
- Description
- Client
- Office
- Service
- Assigned Staff
- Priority
- Current Status
- Date Created
- Last Updated
- Completion Date
- Evaluation Status

Additional metadata includes:

- Attachments
- Comments
- Activity History
- Transfer History
- Assignment History
- Audit Logs

---

## 21.3 Ticket Statuses

A ticket progresses through predefined statuses.

| Status                 | Description                                        |
| ---------------------- | -------------------------------------------------- |
| Draft                  | Ticket is being prepared (optional)                |
| Submitted              | Ticket has been submitted by the client            |
| Waiting for Assignment | Awaiting assignment by the Office Administrator    |
| Assigned               | Assigned to a Service Staff member                 |
| In Progress            | Currently being processed                          |
| Waiting for Client     | Additional information is required from the client |
| Transferred            | Ticket has been transferred to another office      |
| Resolved               | Service has been completed                         |
| Closed                 | Client evaluation completed                        |
| Cancelled              | Ticket cancelled by the client or administrator    |

The system validates all status transitions to ensure workflow integrity.

---

# 22. Ticket Lifecycle

The complete ticket workflow is illustrated below.

```

Client

↓

Create Ticket

↓

Submitted

↓

Waiting for Assignment

↓

Assigned

↓

In Progress

↓

┌───────────────┐
│               │
│ Needs Transfer│
│               │
└──────┬────────┘
       │
       ▼
Transferred
       │
       ▼
Waiting for Assignment
       │
       ▼
Assigned
       │
       ▼
In Progress

↓

Resolved

↓

Evaluation

↓

Closed

```

---

## 22.1 Ticket Creation

Clients initiate a service request by selecting:

- Office
- Service
- Ticket Title
- Description
- Attachments (Optional)

The system automatically assigns:

- Ticket Number
- Submission Timestamp
- Initial Status
- Office Queue

---

## 22.2 Office Queue

After submission, the ticket enters the selected office's queue.

Office Administrators may:

- View incoming tickets
- Prioritize requests
- Assign staff
- Monitor queue workload

Tickets remain in the queue until assigned.

---

## 22.3 Ticket Assignment

Office Administrators assign tickets to qualified Service Staff.

Assignment records include:

- Assigned Staff
- Assigned By
- Assignment Date
- Assignment History

Once assigned, the ticket status changes to **Assigned**.

---

## 22.4 Ticket Processing

Assigned Service Staff process the ticket.

Available actions include:

- View Ticket
- Update Ticket
- Add Comments
- Upload Attachments
- Request Additional Information
- Mark as In Progress
- Resolve Ticket

Every action is recorded in the audit log.

---

## 22.5 Ticket Transfer

If another office is responsible for the request, the ticket may be transferred.

Transfers include:

- Destination Office
- Reason
- Transfer Date
- Transfer Initiator

Transferred tickets re-enter the assignment workflow within the receiving office.

---

## 22.6 Ticket Resolution

Once processing is complete, Service Staff mark the ticket as **Resolved**.

Resolution records include:

- Resolution Summary
- Completion Date
- Staff Member
- Supporting Attachments (Optional)

Clients are notified immediately.

---

## 22.7 Client Evaluation

After resolution, clients may submit an evaluation.

Evaluation forms are determined by the selected service's assigned evaluation template.

Clients may provide:

- Ratings
- Feedback
- Comments

Completed evaluations permanently close the ticket.

---

# 23. Ticket Comments

The system supports threaded ticket discussions.

Authorized users may:

- Add Comments
- View Comments
- Edit Comments (if permitted)
- Delete Comments (if permitted)

Comments are timestamped and linked to the author.

---

# 24. Ticket Attachments

Authorized users may upload supporting files.

Supported attachment types include:

- PDF
- Images
- Microsoft Office Documents
- Other approved file formats

Attachments are linked directly to the ticket and become part of its permanent history.

---

# 25. Ticket Assignment History

Every assignment is preserved.

Each record stores:

- Previous Staff
- New Staff
- Assigned By
- Assignment Date
- Reassignment Date
- Reason (Optional)

Assignment history cannot be modified after creation.

---

# 26. Ticket Transfer History

Transfer records include:

- Source Office
- Destination Office
- Transferred By
- Transfer Date
- Reason

Transfer history provides complete traceability across organizational units.

---

# 27. Ticket Activity History

Every significant action generates an activity record.

Examples include:

- Ticket Created
- Ticket Assigned
- Ticket Updated
- Comment Added
- Attachment Uploaded
- Status Changed
- Ticket Transferred
- Ticket Resolved
- Evaluation Submitted

Activity history is displayed chronologically.

---

# 28. Client Portal

Clients have access to the following features:

- Dashboard
- Create Ticket
- My Tickets
- Ticket Details
- Notifications
- Evaluations
- Profile

Clients may only access their own tickets.

---

# 29. Service Staff Portal

Service Staff members have access to:

- Dashboard
- Assigned Tickets
- Ticket Details
- Comments
- Attachments
- Notifications
- Performance Dashboard

Service Staff may only process tickets assigned to them unless granted additional permissions.

---

# 30. Office Administrator Portal

Office Administrators manage operational workflows.

Available modules include:

- Dashboard
- Office Queue
- Ticket Assignment
- Ticket Transfer
- Office Performance
- Staff Workload
- Office Schedule
- Notifications

Office Administrators oversee all tickets belonging to their assigned office.

---

# 31. Ticket Permissions

The Ticket Management module is fully permission-driven.

Examples include:

### Page Access

```
access_tickets_page
```

### CRUD

```
tickets.view

tickets.create

tickets.update

tickets.delete
```

### Workflow Actions

```
tickets.assign

tickets.transfer

tickets.claim

tickets.resolve

tickets.cancel

tickets.comment

tickets.attachments.manage
```

### Evaluation

```
tickets.evaluate

tickets.evaluation_template.view
```

Permissions determine both interface visibility and backend authorization.

---

# 32. Notifications

Ticket events automatically generate notifications.

Examples include:

- Ticket Submitted
- Ticket Assigned
- Ticket Reassigned
- Ticket Updated
- Ticket Transferred
- Waiting for Client
- Ticket Resolved
- Evaluation Available

Notifications are delivered in real time using Laravel Reverb.

---

# 33. Audit Logging

Every ticket operation is recorded.

Examples include:

- Creation
- Assignment
- Updates
- Transfers
- Comments
- Attachments
- Resolution
- Evaluation

Audit logs provide complete accountability and support compliance requirements.

---

# Part 5 — Operational Management

# 34. Dashboard

## 34.1 Overview

The Dashboard serves as the primary landing page after user authentication. It provides users with real-time information, operational summaries, notifications, and quick access to frequently used modules.

Unlike traditional role-based dashboards, the USM Agapay dashboard follows the Permission-First Authorization Architecture. Dashboard components are dynamically rendered according to the authenticated user's assigned permissions.

A user's role does not determine which dashboard widgets are displayed. Instead, every widget specifies its required permission, allowing the interface to adapt automatically as permissions are granted or revoked.

---

## 34.2 Dashboard Components

The dashboard may include, but is not limited to:

- Ticket Status Summary
- Pending Tickets
- Assigned Tickets
- Office Queue Overview
- Performance Metrics
- Evaluation Statistics
- Recent Activities
- Notifications
- Reports Overview
- System Health
- Quick Actions

Widgets are displayed only when the user possesses the corresponding permission.

---

## 34.3 Dashboard Behavior

Upon login, the system performs the following steps:

1. Authenticate the user.
2. Retrieve assigned permissions.
3. Determine accessible dashboard widgets.
4. Load widget data.
5. Render the personalized dashboard.

Dashboard content updates dynamically whenever user permissions change.

---

## 34.4 Dashboard Permissions

Examples include:

```
dashboard.view

dashboard.pending.view

dashboard.assigned.view

dashboard.performance.office.view

dashboard.performance.staff.view

dashboard.notifications.view

dashboard.activities.view
```

Each widget validates permissions independently.

---

# 35. Reports and Analytics

## 35.1 Overview

The Reports module provides operational insights into service delivery, ticket processing, staff performance, office efficiency, and university-wide analytics.

Reports assist administrators in monitoring service quality, identifying operational bottlenecks, and supporting institutional decision-making.

---

## 35.2 Report Categories

Available reports include:

- University Performance
- Office Performance
- Staff Performance
- Ticket Statistics
- Evaluation Results
- Service Utilization
- Audit Reports
- ARTA Compliance Reports

---

## 35.3 Report Features

Reports support:

- Date filtering
- Office filtering
- Service filtering
- Staff filtering
- Search
- Sorting
- Export

Supported export formats may include:

- PDF
- Excel
- CSV

---

## 35.4 Report Permissions

Examples include:

```
access_reports_page

reports.view

reports.export

reports.performance.university

reports.performance.office

reports.performance.staff

reports.audit.view
```

---

# 36. Notification Management

## 36.1 Overview

The Notification module provides real-time communication between clients, service staff, office administrators, and system administrators.

Notifications inform users of important system events without requiring manual page refreshes.

Real-time delivery is powered by Laravel Reverb.

---

## 36.2 Notification Types

Examples include:

Ticket Events

- Ticket Created
- Ticket Assigned
- Ticket Updated
- Ticket Transferred
- Ticket Resolved
- Ticket Cancelled

Evaluation Events

- Evaluation Available
- Evaluation Submitted

Administrative Events

- Permission Updated
- Role Updated
- User Activated
- User Deactivated

System Events

- Maintenance Notices
- Announcements
- Health Alerts

---

## 36.3 Notification Delivery

Notifications are delivered through:

- In-Application Notifications
- Real-Time Broadcasts (Laravel Reverb)

Future versions may support:

- Email Notifications
- SMS Notifications
- Push Notifications

---

## 36.4 Notification Permissions

Examples:

```
notifications.view

notifications.manage
```

---

# 37. Evaluation Management

## 37.1 Overview

The Evaluation module collects client feedback after ticket resolution to measure service quality and customer satisfaction.

Evaluation templates are assigned to individual services, allowing different services to collect different feedback metrics.

---

## 37.2 Evaluation Workflow

```
Ticket Resolved

↓

Client Notification

↓

Evaluation Available

↓

Client Submission

↓

Results Recorded

↓

Ticket Closed
```

---

## 37.3 Evaluation Features

The module supports:

- Dynamic Evaluation Templates
- Rating Scales
- Text Feedback
- Anonymous Responses (optional)
- Result Aggregation
- Historical Analysis

---

## 37.4 Evaluation Permissions

Examples include:

```
access_evaluations_page

evaluations.view

evaluations.manage

evaluations.submit

evaluations.results.view
```

---

# 38. FAQ Management

## 38.1 Overview

The Frequently Asked Questions (FAQ) module provides users with quick access to commonly requested information regarding university services and system usage.

The objective is to reduce repetitive inquiries and improve user self-service.

---

## 38.2 FAQ Features

Authorized users may:

- Create FAQ Entries
- Edit FAQ Entries
- Archive FAQ Entries
- Categorize FAQs
- Search FAQs

Clients may:

- Browse FAQs
- Search FAQs
- View FAQ Details

---

## 38.3 FAQ Permissions

Examples include:

```
faq.view

faq.manage
```

---

# 39. ARTA Management

## 39.1 Overview

The ARTA Management module supports compliance with the Anti-Red Tape Authority by maintaining service standards, evaluation metrics, and operational transparency.

This module centralizes information required for institutional compliance.

---

## 39.2 ARTA Features

Authorized users may:

- Configure Citizen's Charter
- Maintain Service Standards
- Configure Processing Time
- View Compliance Reports
- Generate ARTA Statistics

---

## 39.3 ARTA Permissions

Examples include:

```
arta.view

arta.manage
```

---

# 40. Audit Logs

## 40.1 Overview

The Audit Log module records significant system events to ensure accountability, traceability, and compliance.

Audit records cannot be modified by end users.

---

## 40.2 Logged Activities

Examples include:

- User Login
- User Logout
- User Creation
- Role Assignment
- Permission Assignment
- Office Creation
- Service Creation
- Ticket Creation
- Ticket Assignment
- Ticket Transfer
- Ticket Resolution
- Evaluation Submission
- System Configuration Changes

---

## 40.3 Audit Features

The module supports:

- Search
- Filtering
- Date Range Filtering
- User Filtering
- Action Filtering
- Export

---

## 40.4 Audit Permissions

Examples include:

```
audit.view

reports.audit.view
```

---

# 41. System Settings

## 41.1 Overview

The System Settings module centralizes configurable application options affecting the entire system.

Only authorized users may modify system settings.

---

## 41.2 Configuration Categories

Settings may include:

- General System Information
- University Information
- Maintenance Mode
- Notification Settings
- File Upload Limits
- Session Configuration
- Dashboard Defaults
- Ticket Number Format
- Application Branding

---

## 41.3 System Health

The module provides operational information including:

- Application Status
- Database Connectivity
- Queue Status
- Broadcast Status
- Storage Usage
- Server Information

---

## 41.4 System Permissions

Examples include:

```
settings.view

system.manage

health.view
```

---

# Part 6 — Technical Architecture and Deployment

# 42. System Architecture

## 42.1 Overview

USM Agapay follows a containerized, client-server architecture that separates the frontend, backend, database, and supporting services into independent Docker containers. This architecture improves scalability, maintainability, and deployment consistency across development and production environments.

The system is deployed on an Ubuntu Server using Docker Compose and is securely administered through a private Tailscale network.

---

## 42.2 High-Level Architecture

```
                        Users
                          │
                          ▼
                  Web Browser (HTTPS)
                          │
                          ▼
                    Nginx Reverse Proxy
                          │
          ┌───────────────┼────────────────┐
          │               │                │
          ▼               ▼                ▼
     Vue Frontend    Laravel API      Laravel Reverb
                          │
                          ▼
                      Redis Cache
                          │
                          ▼
                    SQL Server Database
```

---

## 42.3 Architecture Principles

The system is designed according to the following principles:

- Separation of concerns
- Containerized deployment
- API-first architecture
- Permission-first authorization
- Stateless application containers
- Centralized data storage
- Secure remote administration
- Horizontal scalability

---

# 43. Technology Stack

## Backend

- Laravel 13
- PHP 8.3
- Laravel Sanctum
- Laravel Reverb
- Laravel Queues

---

## Frontend

- Vue 3
- Vue Router
- Pinia
- Tailwind CSS
- Axios

---

## Database

- Microsoft SQL Server

---

## Infrastructure

- Ubuntu Server LTS
- Docker Engine
- Docker Compose
- Nginx
- Redis
- Git
- Tailscale

---

# 44. Docker Architecture

## 44.1 Overview

Each major system component runs inside its own Docker container.

This approach isolates services, simplifies upgrades, and improves maintainability.

---

## 44.2 Container Layout

```
Docker Host

│

├── nginx
├── frontend
├── backend
├── sqlserver
├── redis
├── laravel-reverb
└── queue-worker
```

---

## 44.3 Container Responsibilities

### Nginx

Responsible for:

- Reverse proxy
- HTTPS termination
- Static asset delivery
- Request routing
- Security headers
- Compression

---

### Frontend

Responsible for:

- Vue application
- User interface
- Navigation
- Permission rendering

---

### Backend

Responsible for:

- REST API
- Authentication
- Authorization
- Business logic
- Database access

---

### SQL Server

Responsible for:

- Persistent storage
- Transactions
- Relationships
- Reporting data

---

### Redis

Responsible for:

- Cache
- Queue
- Broadcast support
- Session storage (optional)

---

### Laravel Reverb

Responsible for:

- WebSockets
- Real-time notifications
- Broadcasting

---

### Queue Worker

Responsible for:

- Background jobs
- Notifications
- Email delivery
- Scheduled processing

---

# 45. Database Architecture

## 45.1 Overview

USM Agapay uses Microsoft SQL Server as its primary relational database.

The database stores:

- Users
- Roles
- Permissions
- Offices
- Services
- Staff Assignments
- Tickets
- Ticket History
- Evaluations
- Reports
- Audit Logs

---

## 45.2 Design Principles

The database follows:

- Third Normal Form (3NF)
- Foreign key constraints
- Soft deletion where applicable
- Auditability
- Referential integrity

---

## 45.3 Major Entities

Examples include:

- users
- roles
- permissions
- offices
- services
- office_staff
- tickets
- ticket_assignments
- ticket_transfers
- ticket_comments
- ticket_attachments
- evaluations
- notifications
- audit_logs

---

# 46. API Architecture

## 46.1 Overview

The backend exposes a RESTful API consumed by the Vue frontend.

Authentication is handled using Laravel Sanctum.

Authorization is enforced using Laravel Policies, Gates, and middleware.

---

## 46.2 API Principles

- RESTful design
- JSON responses
- Stateless requests
- Standard HTTP status codes
- Consistent validation responses
- Permission validation on every protected endpoint

---

## 46.3 Response Format

Successful responses follow a consistent JSON structure.

Example:

```json
{
  "success": true,
  "message": "Operation completed successfully.",
  "data": {}
}
```

Error responses include:

- HTTP Status Code
- Error Message
- Validation Errors (if applicable)

---

# 47. Permission Enforcement

## 47.1 Frontend

The frontend dynamically renders:

- Pages
- Navigation
- Dashboard widgets
- Buttons
- Forms
- CRUD actions
- Reports

based on the authenticated user's assigned permissions.

---

## 47.2 Backend

Every protected route validates permissions before executing business logic.

Unauthorized access always returns:

```
HTTP 403 Forbidden
```

Backend authorization remains the authoritative security layer.

---

# 48. Deployment Architecture

## 48.1 Production Environment

The production environment consists of:

- Ubuntu Server LTS
- Docker Engine
- Docker Compose
- Nginx
- SQL Server
- Redis
- Laravel Backend
- Vue Frontend
- Laravel Reverb
- Queue Worker
- Tailscale

---

## 48.2 Deployment Workflow

```
Developer

↓

Git Repository

↓

SSH via Tailscale

↓

Ubuntu Server

↓

git pull

↓

docker compose build

↓

docker compose up -d

↓

php artisan migrate

↓

php artisan optimize

↓

Application Online
```

---

## 48.3 Environment Variables

Application configuration is managed through the `.env` file.

Examples include:

- Database credentials
- Redis configuration
- Broadcast configuration
- Queue configuration
- Mail configuration
- Application URL
- Reverb configuration

---

# 49. Remote Administration

## 49.1 Tailscale

The production server is administered exclusively through a private Tailscale network.

Benefits include:

- No public SSH exposure
- Encrypted communication
- Device authentication
- Secure remote administration
- Simplified network configuration

---

## 49.2 SSH Access

Administrators connect using:

```
Developer PC

↓

Tailscale VPN

↓

Ubuntu Server

↓

SSH

↓

Docker Management
```

SSH access should be restricted to authorized administrators.

---

# 50. Security Architecture

## 50.1 Authentication

- Laravel Sanctum
- Password hashing
- Session validation

---

## 50.2 Authorization

- Policies
- Gates
- Middleware
- Permission-first access control

---

## 50.3 Infrastructure Security

Security measures include:

- Docker container isolation
- Private Tailscale network
- Reverse proxy
- HTTPS
- Environment variable protection
- Database authentication

---

## 50.4 Auditability

Critical system actions are logged for accountability.

Examples include:

- Login
- Logout
- Permission changes
- Role changes
- User management
- Ticket operations
- System configuration changes

---

# 51. Backup and Recovery

## 51.1 Database Backups

The SQL Server database should be backed up on a scheduled basis.

Recommended frequency:

- Daily incremental backups
- Weekly full backups

---

## 51.2 Application Backups

Application backups include:

- Source code
- Docker Compose configuration
- Environment configuration
- Uploaded files

---

## 51.3 Recovery Strategy

Recovery procedures include:

- Database restoration
- Docker container recreation
- Volume restoration
- Environment configuration recovery

---

# 52. Monitoring and Maintenance

## 52.1 Monitoring

The system should be monitored for:

- Container health
- Database connectivity
- Queue processing
- Reverb status
- Disk usage
- CPU usage
- Memory usage

---

## 52.2 Log Management

Logs include:

- Laravel logs
- Nginx logs
- Docker logs
- SQL Server logs
- Queue logs

---

## 52.3 Maintenance

Routine maintenance activities include:

- Operating system updates
- Docker image updates
- Laravel dependency updates
- Database optimization
- Log rotation
- Backup verification
- Tailscale updates
