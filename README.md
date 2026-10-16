# USM Agapay

University of Southern Mindanao service-request and ticketing application.

## Project layout

Keep these sibling directories together: Compose builds images from their relative paths.

| Directory | Purpose |
| --- | --- |
| [usm-agapay-backend](usm-agapay-backend/) | Laravel 13 API, Sanctum, authorization, jobs, and Reverb |
| [usm-agapay-frontend](usm-agapay-frontend/) | Vue 3, Pinia, Vue Router, Vite, and Tailwind CSS |
| [usm-agapay-deploy](usm-agapay-deploy/) | Development/production Compose files and reverse proxy |

Docker uses PHP 8.4 and Node 22. Development includes SQL Server 2022 and MinIO; production connects to external SQL Server. Redis has not been deployed.

## Features

- Google sign-in and permission-controlled pages and API actions.
- Client, service-staff, office-admin, and system-admin dashboards.
- Ticket submission, assignment, transfer, discussion, attachments, and evaluations.
- Reverb-powered chat and notifications.
- Office services, staff assignments, schedules, and ARTA monitoring.
- Reports with a shared header, role-appropriate data, filters, and permitted exports.
- User and office detail modals through **Actions > View details**.
- Roles and permissions, feature availability controls, audit logs, legal pages, and cookie notices.

Uploaded discussion attachments use document icons and download actions rather than automatic previews.

## Getting started

Follow the [Docker Setup Guide](DOCKER_SETUP_GUIDE.md) for environment configuration, fresh setup, first-admin bootstrap, and deployment.

Run Compose from **usm-agapay-deploy** and select one file explicitly:

~~~bash
cd usm-agapay-deploy
docker compose -f docker-compose.dev.yml config --quiet
~~~

There is no default docker-compose.yml and no service named app. The API service is **backend-api**. Configure the deployment directory's .env before following the guide's [fresh development setup](DOCKER_SETUP_GUIDE.md#fresh-development-installation).

Google OAuth is the UI login path at **/login**. The dedicated /admin/login page and endpoint have been removed. Use a real Google account for SYSTEM_ADMIN_EMAIL and a recovery password of at least 16 characters for SYSTEM_ADMIN_PASSWORD. Follow the guide's role-catalog initialization and SystemAdminSeeder instructions.

## Updating existing production

After getting the latest committed source onto the server, run from usm-agapay-deploy. Continue only when each command succeeds:

~~~bash
docker compose -f docker-compose.prod.yml build frontend backend-api
docker compose -f docker-compose.prod.yml run --rm --no-deps backend-api php artisan migrate --force
docker compose -f docker-compose.prod.yml up -d frontend backend-api backend-queue backend-scheduler backend-reverb reverse-proxy
docker compose -f docker-compose.prod.yml ps
~~~

See [production requirements](DOCKER_SETUP_GUIDE.md#production-deployment) before a first deployment. The production file contains host-specific database settings and needs production domain/TLS configuration.

**Do not rerun RolePermissionSeeder on an existing production database.** It recreates permissions and resets built-in role assignments. Existing databases receive the detail permissions through an additive migration; their fresh-install definitions are in RolePermissionSeeder. There is no separate DetailPermissionSeeder.

**View details** requires users.view.details plus users.view, or offices.view.details plus offices.view. Office schedules in the modal additionally require offices.schedule.view. Refresh or sign in again after permissions change.

## Validation

From usm-agapay-frontend:

~~~bash
npm ci
npm run build
npx playwright install chromium
npx playwright test tests/entity-details.spec.js --project=chromium
~~~

See [backend testing](DOCKER_SETUP_GUIDE.md#testing). Feature tests use isolated SQLite; browser tests mock APIs. Verify live SQL Server behavior and authentication separately.

## Documentation

- [Docker Setup Guide](DOCKER_SETUP_GUIDE.md): authoritative setup, deployment, maintenance, and troubleshooting.
- [Deployment-folder entry point](usm-agapay-deploy/docs/DOCKER_SETUP_GUIDE.md): links to the same guide.
