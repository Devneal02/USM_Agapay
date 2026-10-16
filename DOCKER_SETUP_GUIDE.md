# USM Agapay Docker Setup Guide

Updated against the checked-in application and deployment configuration, October 2026.

## Layout and prerequisites

Keep usm-agapay-backend, usm-agapay-frontend, and usm-agapay-deploy as sibling directories. Compose uses relative build paths.

Install Git and Docker with Compose v2 (Linux containers on Windows). Host frontend development uses Node 22; Docker supplies PHP 8.4 and Node 22. Allow sufficient memory for SQL Server and the application.

Run all Compose commands below from **usm-agapay-deploy**. Select **one** file explicitly: docker-compose.dev.yml or docker-compose.prod.yml. They are standalone files, not a base/override pair. No default docker-compose.yml is provided.

Examples use Bash-style commands; PowerShell also supports the shown Docker commands and can use Copy-Item instead of cp. Do not overwrite an existing configured .env during an upgrade.

## Services and ports

| Service | Development | Production |
| --- | --- | --- |
| frontend | Vite on internal port 80 | Built Vue assets served by Nginx on port 80 |
| backend-api | Laravel on internal 8000; API_PORT defaults to host 8001 | Same |
| backend-queue | Database-backed jobs by default | Same |
| backend-scheduler | Laravel scheduler | Same |
| backend-reverb | Internal 8080; host loopback 8080 | Internal 8080 |
| reverse-proxy | Frontend/API/WebSocket routing | Adapt for production domain and TLS |
| sqlserver | SQL Server 2022 Developer; host 1433 by default | Not defined; database is external |
| minio | Named volume minio-data | Host directory /opt/usm-agapay-data/minio |
| db-init / minio-init | One-off setup services | One-off setup services |
| backend-test | Isolated SQLite tests | Also defined; use development/CI for tests |

The deployment .env.example sets HTTP_PORT=8088 and HTTPS_PORT=8443; Compose fallbacks are 8081 and 443. MinIO API/console default to loopback ports 9000/9001.

**The checked-in Nginx file only listens on HTTP port 80.** Publishing an HTTPS port and mounting proxy/certs does not enable TLS.

## Configure the environment

For a new setup only:

~~~bash
cd usm-agapay-deploy
cp .env.example .env
~~~

Deployment .env supplies Compose substitutions and backend container variables. Backend/frontend directory .env files are for running those apps on the host.

Replace placeholders before starting; do not commit credentials.

| Variables | Required configuration |
| --- | --- |
| APP_KEY | Generate once and preserve across deployments |
| APP_ENV / APP_DEBUG | local / true for development; production / false for production |
| DB_CONNECTION / DB_DATABASE | sqlsrv and the intended database name |
| MSSQL_SA_PASSWORD | Strong SQL Server password; Compose supplies it as backend DB_PASSWORD |
| MINIO_ROOT_USER / MINIO_ROOT_PASSWORD | Storage credentials |
| AWS_ACCESS_KEY_ID / AWS_SECRET_ACCESS_KEY | Credentials valid on MinIO; local setup may use matching MinIO root credentials |
| AWS_BUCKET / AWS_USE_PATH_STYLE_ENDPOINT | Bucket name / true |
| AWS_ENDPOINT | Internal storage URL; Compose uses http://minio:9000 |
| AWS_URL | Browser-reachable bucket URL, including for avatar access |
| CACHE_STORE / SESSION_DRIVER / QUEUE_CONNECTION | Set each explicitly to database |
| BROADCAST_CONNECTION | reverb |
| GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET / GOOGLE_REDIRECT_URI | OAuth credentials and exact callback URL |
| REVERB_APP_ID / REVERB_APP_KEY / REVERB_APP_SECRET | Matching server/browser application credentials; keep secret private |
| REVERB_HOST / REVERB_PORT / REVERB_SCHEME | Browser-reachable WebSocket address |
| SYSTEM_ADMIN_EMAIL / SYSTEM_ADMIN_PASSWORD | Bootstrap values, removed after provisioning |
| INSTALL_DEV | true for development/tests; false for production |

For a simple same-origin local setup, override these values from the example:

~~~dotenv
HTTP_PORT=8088
APP_URL=http://localhost:8088
FRONTEND_URL=http://localhost:8088
FRONTEND_API_URL=/api
CORS_ALLOWED_ORIGINS=http://localhost:8088
GOOGLE_REDIRECT_URI=http://localhost:8088/api/auth/google/callback
REVERB_HOST=localhost
REVERB_PORT=8088
REVERB_SCHEME=http
AWS_URL=http://localhost:9000/usm-agapay
~~~

Adjust AWS_URL if the bucket changes. The example's agapay.localhost, agapay-api.localhost, and agapay-ws.localhost names are also routed by Nginx; keep origins and callback settings consistent.

FRONTEND_API_URL becomes VITE_API_URL during the Docker frontend build. Browser URLs must not contain Docker-only service names. Changing frontend build-time values requires rebuilding the frontend.

The dev Vite container uses API_PROXY_TARGET=http://backend-api:8000 and REVERB_PROXY_TARGET=http://backend-reverb:8080. Localhost inside that container means the frontend container itself.

## Fresh development installation

Use this sequence for a **new database**, not an upgrade.

1. Configure the environment and OAuth settings, then validate/build:

~~~bash
docker compose -f docker-compose.dev.yml config --quiet
docker compose -f docker-compose.dev.yml build frontend backend-api
docker compose -f docker-compose.dev.yml run --rm --no-deps backend-api php artisan key:generate --show
~~~

Copy the generated key into deployment .env as APP_KEY. Do not regenerate an existing installation's key.

2. Start dependencies and initialize database/storage:

~~~bash
docker compose -f docker-compose.dev.yml up -d sqlserver minio
docker compose -f docker-compose.dev.yml --profile setup run --rm db-init
docker compose -f docker-compose.dev.yml --profile setup run --rm minio-init
docker compose -f docker-compose.dev.yml run --rm --no-deps backend-api php artisan migrate --force
~~~

db-init creates the database only if absent. minio-init creates the bucket, keeps ticket attachments private, and allows public reads only under avatars/*.

3. Initialize the role catalog on this fresh database only:

~~~bash
docker compose -f docker-compose.dev.yml run --rm --no-deps backend-api php artisan db:seed --class=RolePermissionSeeder --force
~~~

This is explicit because migrations can create detail permissions before any roles exist. SystemAdminSeeder initializes the catalog automatically only when **both** roles and permissions are empty.

4. Supply first-admin values described below, then initialize the account and fresh-install defaults:

~~~bash
docker compose -f docker-compose.dev.yml run --rm --no-deps backend-api php artisan db:seed --class=SystemAdminSeeder --force
docker compose -f docker-compose.dev.yml run --rm --no-deps backend-api php artisan db:seed --class=LegalSeeder --force
docker compose -f docker-compose.dev.yml run --rm --no-deps backend-api php artisan db:seed --class=SiteSettingSeeder --force
docker compose -f docker-compose.dev.yml up -d frontend backend-api backend-queue backend-scheduler backend-reverb reverse-proxy
docker compose -f docker-compose.dev.yml ps
~~~

Review legal/site defaults in the app. Feature, FAQ, and default evaluation initialization are handled by migrations. Do not repeatedly reseed legal or site defaults during upgrades.

Open **http://localhost:8088/login** with the environment above. The direct API address is http://localhost:8001/api; the browser normally uses /api through the proxy.

Create offices, services, and operational users through the app. The current DatabaseSeeder no longer seeds demo offices/users/services, but resets the permission catalog and seeds application defaults. Full db:seed is not an upgrade command.

## Google login and first administrator

Google OAuth is the UI sign-in method, including development. The dedicated /admin/login page and POST /api/admin/login endpoint are removed.

Configure the Google OAuth client with the exact GOOGLE_REDIRECT_URI. Keep browser origins and FRONTEND_URL consistent. The frontend requests a Google sign-in URL from GET /api/auth/google/redirect. After the Google callback, the backend redirects to /auth/callback?code=... on the frontend, which exchanges the short-lived code at POST /api/auth/token.

Before SystemAdminSeeder runs, supply:

- SYSTEM_ADMIN_EMAIL: a real Google account.
- SYSTEM_ADMIN_PASSWORD: recovery password of at least 16 characters.
- Optional SYSTEM_ADMIN_NAME and SYSTEM_ADMIN_OPERATOR for display and audit attribution.

Inject production values through deployment secrets. The seeder creates the first admin and an audit event. It skips if an admin exists, refuses to overwrite an existing email, and does not reset credentials or status.

Remove bootstrap secrets after provisioning and recreate backend services. If maintaining a Laravel config cache, refresh it in the recreated service too. Editing the host environment file alone does not change a running container's environment.

Promote subsequent administrators through **Users > Assign Role**. Deletion, disabling, and demotion have a last-active-system-admin guardrail.

POST /api/auth/login is an emergency API fallback controlled by EMERGENCY_LOGIN_ENABLED, default false. It is not the normal UI login flow.

## Development workflow

Images contain copies of source; the checked-in Compose files do not bind-mount application source. Host edits do not update running containers.

Backend changes:

~~~bash
docker compose -f docker-compose.dev.yml build backend-api
docker compose -f docker-compose.dev.yml run --rm --no-deps backend-api php artisan migrate --force
docker compose -f docker-compose.dev.yml up -d backend-api backend-queue backend-scheduler backend-reverb
~~~

Frontend changes:

~~~bash
docker compose -f docker-compose.dev.yml build frontend
docker compose -f docker-compose.dev.yml up -d frontend
~~~

### Host Vite

Keep Docker API, database, queue, scheduler, and Reverb running. From usm-agapay-frontend:

~~~bash
cp .env.example .env
npm ci
npm run dev -- --port 5173
~~~

For API and broadcasting access from host Vite, configure frontend .env:

~~~dotenv
VITE_API_URL=http://localhost:8001/api
VITE_FRONTEND_URL=http://localhost:5173
VITE_HMR_HOST=localhost
VITE_HMR_PORT=5173
VITE_REVERB_HOST=localhost
VITE_REVERB_PORT=8080
VITE_REVERB_SCHEME=http
~~~

Set VITE_REVERB_APP_KEY to the server's public app key. In deployment .env, set FRONTEND_URL=http://localhost:5173, allow that origin in CORS_ALLOWED_ORIGINS, and set/register GOOGLE_REDIRECT_URI=http://localhost:8001/api/auth/google/callback. Recreate backend services after changing their environment. Use localhost consistently.

Vite defaults to port 80; explicitly pass --port 5173. If using its relative /api proxy instead, the host default target is http://127.0.0.1:8001, configurable with API_PROXY_TARGET. Broadcasting also needs a reachable /broadcasting/auth endpoint.

## Production deployment

The production Compose file contains host-specific settings:

- No sqlserver service exists. API, queue, scheduler, and db-init use **172.22.0.1**. Reverb uses **host.docker.internal** with a host-gateway mapping. Verify all reach the intended SQL Server or change the Compose entries.
- Explicit Compose DB_HOST, DB_USERNAME, and DB_PASSWORD values override the same .env keys. Editing .env alone will not change an overridden host or username.
- MinIO uses **/opt/usm-agapay-data/minio**; provision suitable ownership and storage.
- Set APP_ENV=production, APP_DEBUG=false, INSTALL_DEV=false and actual HTTPS frontend, callback, storage, and WebSocket addresses.
- Set FRONTEND_API_URL=/api for same-origin deployment. The production fallback still points to localhost; do not rely on it.
- Configure domain/TLS at the proxy or upstream ingress. The supplied Nginx file has local hostnames and HTTP listeners only.
- Preserve APP_KEY, persistent data, credentials, and deployment environment between releases.

### First production installation

Prepare external SQL Server, TLS routing, storage, secrets, and deployment .env. Supply a generated APP_KEY before migrations; the development key-generation command works with the production filename too after building.

~~~bash
docker compose -f docker-compose.prod.yml config --quiet
docker compose -f docker-compose.prod.yml build frontend backend-api
docker compose -f docker-compose.prod.yml up -d minio
docker compose -f docker-compose.prod.yml --profile setup run --rm db-init
docker compose -f docker-compose.prod.yml --profile setup run --rm minio-init
docker compose -f docker-compose.prod.yml run --rm --no-deps backend-api php artisan migrate --force
~~~

On this **fresh database only**, initialize the catalog, administrator, and defaults:

~~~bash
docker compose -f docker-compose.prod.yml run --rm --no-deps backend-api php artisan db:seed --class=RolePermissionSeeder --force
docker compose -f docker-compose.prod.yml run --rm --no-deps backend-api php artisan db:seed --class=SystemAdminSeeder --force
docker compose -f docker-compose.prod.yml run --rm --no-deps backend-api php artisan db:seed --class=LegalSeeder --force
docker compose -f docker-compose.prod.yml run --rm --no-deps backend-api php artisan db:seed --class=SiteSettingSeeder --force
docker compose -f docker-compose.prod.yml up -d frontend backend-api backend-queue backend-scheduler backend-reverb reverse-proxy
~~~

Review seeded legal content before opening the service to users.

### Updating existing production

Get the intended committed release onto the server and retain a recoverable database/storage backup. Run each command only after the previous succeeds:

~~~bash
docker compose -f docker-compose.prod.yml build frontend backend-api
docker compose -f docker-compose.prod.yml run --rm --no-deps backend-api php artisan migrate --force
docker compose -f docker-compose.prod.yml up -d frontend backend-api backend-queue backend-scheduler backend-reverb reverse-proxy
docker compose -f docker-compose.prod.yml ps
~~~

The one-off migration uses the new backend image. Recreating queue, scheduler, and Reverb updates their code too. Frontend-only deployment is insufficient for new backend endpoints or migrations.

Check /up, Google login, reports, and changed pages after deployment. Recent migrations are additive; future schema changes may need a maintenance window and release-specific steps.

Do not run **migrate:fresh**, **migrate:refresh**, full **db:seed**, or **RolePermissionSeeder** on an existing production database. Do not delete persistent volumes to fix an application error.

### Detail permissions

Migration **2026_10_12_000001_add_detail_permissions** registers:

- **users.view.details**, requiring **users.view**.
- **offices.view.details**, requiring **offices.view**.

It grants newly introduced permissions to System Administrator when the prerequisite exists, without resetting custom roles. Assign them to other roles in Roles & Permissions. Their fresh-install definitions live in RolePermissionSeeder; DetailPermissionSeeder has been removed.

Use **Users/Offices > row Actions > View details**. Office schedules in the modal also require offices.schedule.view. Refresh or sign in again after deployment/permission changes.

Already-applied migrations are skipped. Seeder consolidation does not require reseeding a migrated database.

## Testing

Use development/CI, not production data. From usm-agapay-deploy:

~~~bash
docker compose -f docker-compose.dev.yml --profile test build backend-test
docker compose -f docker-compose.dev.yml --profile test run --rm --no-deps backend-test
~~~

The test service uses SQLite :memory:, array cache/session, and synchronous queues. These overrides apply only to backend-test. It shares the backend image tag: do not build a test image over a production image on a production host.

Focused checks:

~~~bash
docker compose -f docker-compose.dev.yml --profile test run --rm --no-deps backend-test php vendor/phpunit/phpunit/phpunit tests/Feature/EntityDetailsTest.php tests/Feature/SystemAdmin/RoleManagementTest.php
~~~

From usm-agapay-frontend:

~~~bash
npm ci
npm run build
npx playwright install chromium
npx playwright test tests/entity-details.spec.js --project=chromium
~~~

Browser tests mock APIs. SQLite tests and frontend builds do not prove SQL Server compatibility or a complete Google sign-in; verify those after deployment.

## Troubleshooting and operations

Substitute the production filename when operating production:

~~~bash
docker compose -f docker-compose.dev.yml ps
docker compose -f docker-compose.dev.yml logs --tail=100 frontend backend-api backend-queue backend-reverb reverse-proxy
docker compose -f docker-compose.dev.yml exec -T backend-api php artisan migrate:status
~~~

| Symptom | Check |
| --- | --- |
| Vite ECONNREFUSED on Google redirect | Backend availability and proxy target: backend-api:8000 in Docker, published API port on the host |
| Missing /app/package.json after moving the project | Rebuild/recreate from the current directory; check stale external bind mounts |
| Details action absent | Updated frontend/backend images, migration, permissions, and refreshed login state |
| Office report 500 | Logs; fixed transfer queries use transferred_at, while old images may query nonexistent created_at |
| Bare API URL returns 401 | Address-bar navigation does not include the app's bearer token |
| Google callback fails | Exact callback, consistent hostnames, cookies, frontend URL, credentials, shared database cache |
| Chat/notifications do not update | Queue, Reverb, matching public key, browser WebSocket URL, broadcasting authorization |
| Avatar/attachment failures | Browser AWS_URL, internal AWS_ENDPOINT, bucket policy, credentials, proxy CSP; discussion uploads intentionally use document icons |
| HTTPS refused | Configure TLS termination; publishing the port alone is insufficient |
| Production SQL connection fails | Explicit Compose hosts and database connectivity from every backend service |

The API entrypoint recreates the public-storage symlink. Clearing all cache is not routine deployment: cache also holds temporary OAuth state.

Redis was discussed but is not deployed. Keep cache, sessions, and queues explicitly configured for the database unless deliberately deploying another backend.

### Persistent data and backups

Development uses named volumes for SQL Server, MinIO, and public storage. Production uses external SQL Server, a MinIO host directory, and the public-storage volume. Preserve these independently of containers.

Scripts under usm-agapay-deploy/backups are legacy helpers, not a verified production procedure. The database helper assumes a deploy-sqlserver-1 container, but production SQL Server is external; the storage helper also has legacy defaults. Adapt/test them before use. Use the external database's backup/restore procedure and a verified MinIO backup process.

Compose down stops/removes containers and networks; adding -v removes Compose volumes and can destroy development data. Routine releases rebuild/recreate without deleting volumes.
