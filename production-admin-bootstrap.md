# First system administrator and Google sign-in

All users, including system administrators, sign in at `/login` with Google.
The dedicated `/admin/login` page and API endpoint have been removed.

## Fresh production database

1. Configure Google OAuth for the deployed frontend and API. The backend needs
   `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` (the API's
   `/api/auth/google/callback` URL), and `FRONTEND_URL`. Use HTTPS and keep the
   frontend and API on the same site for the OAuth browser-binding cookie.
2. Choose the exact Google account email the first administrator will use.
   A personal `@gmail.com` account requires an External Google OAuth audience;
   an Internal audience is limited to its Google Workspace organization.
   If using Google's testing audience, add the account to Test users.
   See [Google's audience configuration guide](https://developers.google.com/workspace/marketplace/configure-oauth-consent-screen).
3. Inject these values into the backend runtime through your deployment's secret
   manager. The app reads environment variables; it cannot verify which secret
   manager supplied them. This repository does not provision a secret manager.

   ```dotenv
   APP_ENV=production
   SYSTEM_ADMIN_EMAIL=your-admin@gmail.com
   SYSTEM_ADMIN_PASSWORD=<separate random Agapay recovery password, at least 16 characters>
   SYSTEM_ADMIN_NAME="System Administrator"
   SYSTEM_ADMIN_OPERATOR=<deployment operator or change-ticket identifier>
   EMERGENCY_LOGIN_ENABLED=false
   ```

   **Do not use the Google account password.** Keep the separate Agapay recovery
   password in an approved password manager. A local, uncommitted `.env` is
   suitable for development; do not commit real credentials or paste them into chat.
4. Run in the backend directory/container after the environment is available:

   ```sh
   php artisan config:clear
   php artisan migrate --force
   php artisan db:seed --class=SystemAdminSeeder --force
   ```

   For the repository's production Compose stack, run from `usm-agapay-deploy`:

   ```sh
   docker compose -f docker-compose.prod.yml exec backend-api php artisan config:clear
   docker compose -f docker-compose.prod.yml exec backend-api php artisan migrate --force
   docker compose -f docker-compose.prod.yml exec backend-api php artisan db:seed --class=SystemAdminSeeder --force
   ```

   Inject secrets into the **container's environment**, not only the host shell.
   If you change the Compose `env_file`, recreate the backend containers to load
   those changes before running these commands; a restart alone does not reload it.
5. Open the frontend `/login`, choose **Sign in with Google** on the sign-in tab,
   and select the exact email above. Do not choose sign-up for this account:
   bootstrap already created it. The verified Google identity is linked by email
   on first sign-in and the account opens the SYSTEM dashboard.
6. Remove the `SYSTEM_ADMIN_*` bootstrap inputs from the runtime secrets after
   successful provisioning, refresh the runtime environment, then run
   `php artisan config:cache`. This removes the bootstrap password from cached
   configuration too. Retain the recovery password only in the password manager.

`SystemAdminSeeder` initializes the roles/permissions catalog only when it is
completely empty. It does not seed offices, services, clients, or demo accounts.
It refuses to overwrite an existing user and skips if **any** system admin exists,
including disabled admins. Rerunning it cannot reset a password, reactivate an
account, or create another admin from stale environment values.

Do not run `migrate:fresh` or the development seeders against production.
Use the explicit command above. As a safety net, `DatabaseSeeder` delegates only
to first-admin bootstrap when `APP_ENV=production`. Do not manually rerun
`RolePermissionSeeder` on an established database: it resets the permission catalog.
Business offices, services, legal documents, and branding are separate setup tasks.

## Additional administrators

Have the new Google account register through normal Google sign-up, or create a
regular user with that exact email. An existing system administrator opens
**Users → Assign Role → System Administrator**. New user creation continues to
require create-then-promote; delegated role managers cannot grant system-admin access.

Existing databases are not fresh bootstrap targets. If only demo or inaccessible
admins exist, the seeder deliberately skips. Use an existing authorized admin or
an approved, audited server-side account recovery procedure; do not delete accounts
or reset the database to get past the safeguard.

## Emergency password API

Outside `local` and `testing`, `POST /api/auth/login` returns 404 unless
`EMERGENCY_LOGIN_ENABLED=true`. When temporarily enabled, it accepts only a
non-suspended, non-disabled system admin's email and **Agapay recovery password**.
It remains rate limited and records `auth.emergency_login` in the audit log.
There is no password login UI. Do not put passwords or returned tokens in URLs,
shell history, screenshots, or tickets.

During an approved recovery, restrict this endpoint to trusted operator networks
at the ingress and prevent direct access to API ports that would bypass that
restriction. Those network rules must be configured by the deployment operator;
they are not supplied by the application flag. Send an HTTPS JSON POST using an
approved API client with secret storage, then use the returned bearer token for
the required administrative API action. Disable the flag and rebuild config cache
afterward, and revoke the recovery session with `POST /api/auth/logout`.

The API cannot bypass a suspended/disabled Agapay account. A Google-only outage
does not prevent use of a separately provisioned recovery password.

## Lockout prevention and audit

User deletion, status changes, individual role changes, and bulk role changes run
under a shared database row lock. A mutation that would remove the last system
admin able to sign in rolls back with HTTP 409. Warning accounts still count as
able to sign in. Existing self-deletion/self-demotion protections also remain.

Bootstrap writes `system_admin.bootstrapped` with the selected email, operator
label, and host, without passwords or tokens. The operator label is supplied by
deployment configuration, not authenticated human identity; retain deployment
platform audit logs for that attribution. In-app promotions/demotions already
record the authenticated actor as `user.role_changed`.
