# USM Agapay — Docker Setup Guide

Complete guide to setting up the USM Agapay system using Docker Compose with the split-repository architecture.

---

## Table of Contents

1. [Architecture Overview](#architecture-overview)
2. [Prerequisites](#prerequisites)
3. [Repository Setup](#repository-setup)
4. [First-Time Docker Setup](#first-time-docker-setup)
5. [Running the Application](#running-the-application)
6. [QA Demo Users](#qa-demo-users)
7. [Google OAuth Setup (Optional)](#google-oauth-setup-optional)
8. [Development Workflow](#development-workflow)
9. [Running Tests](#running-tests)
10. [Useful Commands](#useful-commands)
11. [Troubleshooting](#troubleshooting)
12. [Production Deployment](#production-deployment)
13. [Architecture Reference](#architecture-reference)

---

## Architecture Overview

USM Agapay uses a **split-repository architecture** with three Git repos:

```
Projects/
├── usm-agapay-backend/     # Laravel 12 API (PHP 8.4)
├── usm-agapay-frontend/    # Vue 3 SPA (Vite + Tailwind CSS)
└── usm-agapay-deploy/      # Docker Compose orchestration & proxy
```

The `usm-agapay-deploy` repo orchestrates everything through Docker Compose. It builds images from the sibling `backend` and `frontend` repos and runs the full stack:

| Service              | Internal Port | Proxy Hostname (Local)             |
|----------------------|---------------|------------------------------------|
| Frontend (Nginx+Vue) | 80            | `http://agapay.localhost:8088`     |
| Backend API (PHP)    | 8000          | `http://agapay-api.localhost:8088` |
| Reverb WebSocket     | 8080          | `http://agapay-ws.localhost:8088`  |

**Backend Reverb WebSocket Service**

The `backend-reverb` container runs Laravel Reverb, providing a WebSocket server for real‑time UI updates (e.g., notifications, live ticket feeds). It listens on internal port `8080` and is exposed to the host via the reverse proxy on `agapay-ws.localhost:8088`. The service is started automatically with `docker compose up -d`, but you can also start it manually with:
```
# Start the Reverb service only
docker compose up -d backend-reverb
```
Reverb uses the same `.env` configuration for its Redis connection and broadcasting settings as the API.

| SQL Server 2022      | 1433          | `localhost:1433` (direct)          |
| MinIO (S3-compat)    | 9000 / 9001   | `localhost:9000` / `localhost:9001`|

```
                     ┌──────────────────────────────────┐
                     │    Nginx Reverse Proxy (:8088)    │
                     └──┬──────────┬──────────┬─────────┘
                        │          │          │
            ┌───────────┘    ┌─────┘    ┌─────┘
            ▼                ▼          ▼
     ┌─────────────┐  ┌──────────┐  ┌──────────┐
     │   Frontend   │  │ Backend  │  │  Reverb  │
     │ (Nginx+Vue)  │  │   API    │  │(WebSocket│
     └─────────────┘  └──┬──┬────┘  └──────────┘
                          │  │
                    ┌─────┘  └─────┐
                    ▼              ▼
              ┌──────────┐  ┌──────────┐
              │SQL Server│  │  MinIO   │
              │  2022    │  │(S3 Store)│
              └──────────┘  └──────────┘
```

---

## Prerequisites

### Required Software

| Software          | Minimum Version | Check Command            |
|-------------------|-----------------|--------------------------|
| Docker Engine     | 24.0+           | `docker --version`       |
| Docker Compose v2 | 2.20+           | `docker compose version` |
| Git               | 2.30+           | `git --version`          |

> **Note:** Docker Desktop (Windows/Mac) includes both Docker Engine and Compose. On Linux, install them separately if needed.

### System Requirements

- **RAM:** 4 GB minimum (8 GB recommended — SQL Server alone requires ~2 GB)
- **Disk:** 10 GB free for images and volumes
- **CPU:** 2+ cores recommended

### Port Availability

The default setup uses these ports. Make sure they're free:

| Port  | Service              |
|-------|----------------------|
| 8088  | Reverse proxy (HTTP) |
| 8443  | Reverse proxy (HTTPS)|
| 1433  | SQL Server           |
| 9000  | MinIO API            |
| 9001  | MinIO Console        |

Check if ports are in use:

```bash
# Linux/Mac
sudo lsof -i :8088 -i :1433 -i :9000 -i :9001

# Windows (PowerShell)
netstat -ano | findstr "8088 1433 9000 9001"
```

---

## Repository Setup

### 1. Clone All Three Repos

Clone the repos so they sit side-by-side in the same parent directory:

```bash
cd ~/Desktop/Projects   # or wherever you keep your projects

git clone https://github.com/De1m0z/usm-agapay-backend.git
git clone https://github.com/De1m0z/usm-agapay-frontend.git
git clone https://github.com/De1m0z/usm-agapay-deploy.git
```

Your directory structure should look like:

```
Projects/
├── usm-agapay-backend/
├── usm-agapay-frontend/
└── usm-agapay-deploy/
```

> **Important:** The three repos MUST be sibling directories. The `docker-compose.yml` references `../usm-agapay-backend` and `../usm-agapay-frontend` for build contexts.

### 2. Create Your Environment File

```bash
cd usm-agapay-deploy

# For local development:
cp .env.local.example .env

# For production deployment:
# cp .env.production.example .env
```

> **Tip:** The `.env` file is gitignored. Your local secrets stay on your machine.

---

## First-Time Docker Setup

Run these commands **in order** from the `usm-agapay-deploy` directory:

### Step 1 — Build the Docker Images

```bash
docker compose build
```

### Step 2 — Start the Database and Object Storage

```bash
docker compose up -d sqlserver minio
```

Wait ~15 seconds for SQL Server to finish starting. You can check its status:

```bash
docker compose logs -f sqlserver
# Look for: "SQL Server is now ready for client connections"
# Press Ctrl+C to stop following logs
```

#### Step 2b — Initialise Database and MinIO Buckets

```bash
# Create the USM_Agapay database in SQL Server
docker compose --profile setup run --rm db-init

# Create the MinIO storage bucket
docker compose --profile setup run --rm minio-init
```

These one‑off containers run the necessary migrations and bucket creation, then exit.

#### Step 2c — Start the Reverb WebSocket Service (if not already running)

```bash
docker compose up -d backend-reverb
```

The Reverb service is required for real‑time features such as live ticket updates.

### Step 3 — Run Database Migrations

```bash
docker compose run --rm backend-api php artisan migrate --force
```

This creates all the application tables in SQL Server.

### Step 4 — Seed Demo Users (Optional, Recommended)

```bash
docker compose run --rm backend-api php artisan db:seed --force
```

This seeds the QA demo users (see [QA Demo Users](#qa-demo-users) below).

### Step 5 — Start Everything

```bash
docker compose up -d
```

This starts all services:
- `reverse-proxy` — Nginx routing by hostname
- `frontend` — Vue SPA served by Nginx
- `backend-api` — Laravel API server
- `backend-queue` — Laravel queue worker
- `backend-scheduler` — Laravel task scheduler
- `backend-reverb` — Laravel Reverb WebSocket server
- `sqlserver` — Microsoft SQL Server 2022
- `minio` — MinIO S3‑compatible object storage


This builds two images:
- **usm-agapay-frontend** — Multi-stage: builds the Vue app with Vite, then serves the static bundle with Nginx
- **usm-agapay-backend** — PHP 8.4 with SQL Server drivers (`pdo_sqlsrv`), Composer dependencies installed

> **Note:** The first build takes 5–10 minutes depending on your internet speed. Subsequent builds use Docker layer caching and are much faster.

### Step 2 — Start the Database and Object Storage

```bash
docker compose up -d sqlserver minio
```

Wait ~15 seconds for SQL Server to finish starting. You can check its status:

```bash
docker compose logs -f sqlserver
# Look for: "SQL Server is now ready for client connections"
# Press Ctrl+C to stop following logs
```

### Step 3 — Create the Database and MinIO Bucket

```bash
# Create the USM_Agapay database in SQL Server
docker compose --profile setup run --rm db-init

# Create the MinIO storage bucket
docker compose --profile setup run --rm minio-init
```

The `db-init` container connects to SQL Server (retrying up to 60 times with 2-second waits) and creates the `USM_Agapay` database if it doesn't exist.

### Step 4 — Run Database Migrations

```bash
docker compose run --rm backend-api php artisan migrate --force
```

This creates all the application tables in SQL Server.

### Step 5 — Seed Demo Users (Optional, Recommended)

```bash
docker compose run --rm backend-api php artisan db:seed --force
```

This seeds the QA demo users (see [QA Demo Users](#qa-demo-users) below).

### Step 6 — Start Everything

```bash
docker compose up -d
```

This starts all services:
- `reverse-proxy` — Nginx routing by hostname
- `frontend` — Vue SPA served by Nginx
- `backend-api` — Laravel API server
- `backend-queue` — Laravel queue worker
- `backend-scheduler` — Laravel task scheduler
- `backend-reverb` — Laravel Reverb WebSocket server
- `sqlserver` — Microsoft SQL Server 2022
- `minio` — MinIO S3-compatible object storage

### Step 7 — Verify

Open your browser:

| URL                                  | Expected Result                    |
|--------------------------------------|------------------------------------|
| http://agapay.localhost:8088         | USM Agapay login page              |
| http://agapay-api.localhost:8088     | `{"name":"USM Agapay","service":"USM Agapay API","status":"ok"}` |
| http://localhost:9001                | MinIO Console (login with `agapay_minio` / `Agapay_MinIO!2026`) |

> **How `*.localhost` works:** Modern browsers resolve `*.localhost` to `127.0.0.1` automatically. No `/etc/hosts` editing needed.

---

## QA Demo Users

If you seeded the database, these test accounts are available. Use the **Demo Access** dropdown on the login page for quick access:

| Email                        | Password   | Role          |
|------------------------------|------------|---------------|
| `client1@email.test`        | `password` | Client        |
| `client2@email.test`        | `password` | Client        |
| `aro.staff@email.test`      | `password` | ARO Staff     |
| `icto.staff@email.test`     | `password` | ICTO Staff    |
| `aro.admin@email.test`      | `password` | ARO Office Admin |
| `icto.admin@email.test`     | `password` | ICTO Office Admin |
| `system.admin@email.test`   | `password` | System Admin  |

---

## Google OAuth Setup (Optional)

The backend has Google OAuth wiring built in. To enable real Google sign-in:

### 1. Create Google OAuth Credentials

1. Go to [Google Cloud Console → Credentials](https://console.cloud.google.com/apis/credentials)
2. Create a new **OAuth 2.0 Client ID** (Web application type)
3. Add the authorized redirect URI:
   ```
   http://agapay-api.localhost:8088/api/auth/google/callback
   ```

### 2. Set the Credentials in `.env`

Edit your `usm-agapay-deploy/.env`:

```env
GOOGLE_CLIENT_ID=your-client-id-here.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=your-client-secret-here
```

### 3. Restart the Backend

```bash
docker compose restart backend-api
```

---

## Development Workflow

### Frontend Development (Hot Reload)

For active frontend development, you can run the Vite dev server outside Docker with hot module replacement:

```bash
cd ../usm-agapay-frontend
cp .env.example .env

# Edit .env if needed:
# VITE_API_URL=http://agapay-api.localhost:8088/api

npm install
npm run dev
```

This gives you instant hot-reloading at `http://localhost:5173`. The API calls go to the Docker-hosted backend.

### Backend Development

For backend changes, you need to rebuild the backend image:

```bash
# From usm-agapay-deploy/
docker compose build backend-api
docker compose up -d backend-api backend-queue backend-scheduler backend-reverb
```

### Quick Rebuild After Code Changes

```bash
# Rebuild and restart only what changed
docker compose up -d --build backend-api
docker compose up -d --build frontend
```

### Running Artisan Commands

```bash
# Run any artisan command inside the backend container
docker compose exec backend-api php artisan <command>

# Examples:
docker compose exec backend-api php artisan migrate
docker compose exec backend-api php artisan tinker
docker compose exec backend-api php artisan route:list
docker compose exec backend-api php artisan queue:restart
```

> **Note:** Use `exec` for running containers, `run --rm` for one-off containers.

---

## Running Tests

### Backend Tests (PHPUnit)

The `backend-test` service is preconfigured to run tests with SQLite in-memory (no SQL Server needed):

```bash
# Run all tests
docker compose --profile test run --rm backend-test

# Run a specific test
docker compose run --rm backend-api php artisan test --filter=TicketTest
```

Test environment details:
- Database: SQLite `:memory:` (fast, no SQL Server dependency)
- Cache/Session/Queue: Array drivers
- Mail: Array driver (no real emails sent)

### Frontend Tests

```bash
cd ../usm-agapay-frontend
npm test
```

---

## Useful Commands

### Service Management

```bash
# Start all services
docker compose up -d

# Stop all services (data preserved in volumes)
docker compose down

# Stop and remove volumes (DELETES ALL DATA)
docker compose down -v

# Restart a specific service
docker compose restart backend-api

# View running services
docker compose ps
```

### Logs

```bash
# Follow all logs
docker compose logs -f

# Follow specific service logs
docker compose logs -f backend-api
docker compose logs -f backend-queue
docker compose logs -f reverse-proxy

# Show last 50 lines
docker compose logs --tail=50 backend-api
```

### Database Operations

```bash
# Run migrations
docker compose exec backend-api php artisan migrate --force

# Fresh migration (DROPS ALL TABLES)
docker compose exec backend-api php artisan migrate:fresh --seed

# Database seed only
docker compose exec backend-api php artisan db:seed --force

# Connect to SQL Server directly
docker compose exec sqlserver /opt/mssql-tools18/bin/sqlcmd \
  -S localhost -U sa -P 'Agapay_Strong!2026' \
  -C -d USM_Agapay
```

### MinIO Management

```bash
# Access MinIO Console (browser)
# http://localhost:9001
# Username: agapay_minio
# Password: Agapay_MinIO!2026

# List buckets via CLI
docker compose exec minio mc alias set local http://localhost:9000 agapay_minio 'Agapay_MinIO!2026'
docker compose exec minio mc ls local/
```

### Cleanup

```bash
# Remove stopped containers
docker compose rm -f

# Remove images built by this compose file
docker compose down --rmi local

# Full cleanup (containers + volumes + images)
docker compose down -v --rmi local

# Prune unused Docker resources system-wide
docker system prune -af
```

---

## Troubleshooting

### "Connection refused" on `agapay.localhost:8088`

1. Check that all containers are running:
   ```bash
   docker compose ps
   ```
2. If any service shows `Exit`, check its logs:
   ```bash
   docker compose logs <service-name>
   ```

### Backend Returns SQLite Errors Instead of SQL Server

This happens when Docker environment variables aren't being passed correctly.

**Fix:** The deploy compose uses `php artisan serve --no-reload` specifically to prevent this. If you see SQLite errors:

1. Verify `DB_CONNECTION=sqlsrv` in your `.env`
2. Restart the backend:
   ```bash
   docker compose restart backend-api
   ```
3. Check the runtime config:
   ```bash
   docker compose exec backend-api php artisan config:show database
   ```

### SQL Server Won't Start (Insufficient Memory)

SQL Server requires at least 2 GB of RAM. If it crashes immediately:

```bash
docker compose logs sqlserver
# Look for: "sqlservr: This program requires a machine with at least 2000 megabytes of memory."
```

**Fix:** Increase Docker's memory allocation (Docker Desktop → Settings → Resources → Memory ≥ 4 GB).

### Frontend Shows Blank Page

1. Check the browser console for errors (F12 → Console)
2. Verify the API URL is reachable:
   ```bash
   curl http://agapay-api.localhost:8088
   ```
3. Rebuild the frontend with the correct API URL:
   ```bash
   docker compose build --no-cache frontend
   docker compose up -d frontend
   ```

### Port Already in Use

Change the ports in your `.env`:

```env
HTTP_PORT=8089          # Change from 8088
MSSQL_HOST_PORT=1434    # Change from 1433
MINIO_API_PORT=9002     # Change from 9000
MINIO_CONSOLE_PORT=9003 # Change from 9001
```

Then restart:
```bash
docker compose down
docker compose up -d
```

### Rebuild From Scratch

If things are completely broken:

```bash
# Nuclear option — removes everything
docker compose down -v --rmi local
docker compose build --no-cache
docker compose up -d sqlserver minio
sleep 20
docker compose --profile setup run --rm db-init
docker compose --profile setup run --rm minio-init
docker compose run --rm backend-api php artisan migrate --force
docker compose run --rm backend-api php artisan db:seed --force
docker compose up -d
```

---

## Production Deployment

### Environment Configuration

```bash
cp .env.production.example .env
```

Edit `.env` with production values:

```env
APP_ENV=production
APP_DEBUG=false
INSTALL_DEV=false

# Generate a new app key
# docker compose run --rm backend-api php artisan key:generate --show
APP_KEY=base64:xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx

# Real domain names
APP_URL=https://agapay-api.usm.edu.ph
FRONTEND_URL=https://agapay.usm.edu.ph

# Strong passwords
MSSQL_SA_PASSWORD=<generate-a-strong-password>
MINIO_ROOT_PASSWORD=<generate-a-strong-password>

# Google OAuth
GOOGLE_CLIENT_ID=<your-prod-client-id>
GOOGLE_CLIENT_SECRET=<your-prod-client-secret>
GOOGLE_REDIRECT_URI=https://agapay-api.usm.edu.ph/api/auth/google/callback
```

### TLS / HTTPS

TLS certificate management is left to university ICT policy. Options:

1. Place real certificates in `proxy/certs/` and update `proxy/nginx.conf`
2. Replace the Nginx proxy with the university's standard reverse proxy
3. Use Let's Encrypt with a certbot sidecar

### Nginx Configuration for Production

Update `proxy/nginx.conf` with the production hostnames:

```nginx
server_name agapay.usm.edu.ph;       # instead of agapay.localhost
server_name agapay-api.usm.edu.ph;   # instead of agapay-api.localhost
server_name agapay-ws.usm.edu.ph;    # instead of agapay-ws.localhost
```

### Backup Strategy

Before going live, complete the backup runbook in `backups/README.md`:

- SQL Server scheduled full backups
- MinIO bucket replication/backup
- Off-server retention
- Monthly restore drills

---

## Architecture Reference

### Docker Compose Services

| Service            | Image Source        | Role                           | Profile  |
|--------------------|---------------------|--------------------------------|----------|
| `reverse-proxy`    | `nginx:1.27-alpine` | Hostname-based routing         | default  |
| `frontend`         | Built from `../usm-agapay-frontend` | Vue SPA static files  | default  |
| `backend-api`      | Built from `../usm-agapay-backend`  | Laravel API server    | default  |
| `backend-queue`    | Same backend image  | Queue worker                   | default  |
| `backend-scheduler`| Same backend image  | Scheduled tasks                | default  |
| `backend-reverb`   | Same backend image  | WebSocket server               | default  |
| `sqlserver`        | `mcr.microsoft.com/mssql/server:2022-latest` | Database | default |
| `minio`            | `minio/minio:latest`| S3-compatible file storage     | default  |
| `db-init`          | Same backend image  | Creates SQL Server database    | `setup`  |
| `minio-init`       | `minio/mc:latest`   | Creates MinIO bucket           | `setup`  |
| `backend-test`     | Same backend image  | PHPUnit test runner            | `test`   |

### Docker Volumes

| Volume            | Purpose                      |
|-------------------|------------------------------|
| `sqlserver-data`  | SQL Server database files    |
| `minio-data`      | MinIO object storage files   |

### Key Configuration Files

| File                                        | Purpose                              |
|---------------------------------------------|--------------------------------------|
| `usm-agapay-deploy/docker-compose.yml`     | Service orchestration                |
| `usm-agapay-deploy/.env`                   | Environment variables (all services) |
| `usm-agapay-deploy/proxy/nginx.conf`       | Reverse proxy routing rules          |
| `usm-agapay-backend/docker/php/Dockerfile` | PHP image with SQL Server drivers    |
| `usm-agapay-frontend/Dockerfile`           | Multi-stage Vue build + Nginx serve  |
| `usm-agapay-frontend/nginx.conf`           | Frontend SPA routing (try_files)     |

### Network Flow

1. All HTTP traffic enters through the **reverse proxy** on port `8088`
2. The proxy routes by hostname:
   - `agapay.localhost` → `frontend:80` (Nginx serving Vue static files)
   - `agapay-api.localhost` → `backend-api:8000` (Laravel PHP server)
   - `agapay-ws.localhost` → `backend-reverb:8080` (WebSocket upgrade)
3. The backend connects to `sqlserver:1433` and `minio:9000` on the internal Docker network
4. The frontend SPA makes API calls to the backend through the proxy (via `VITE_API_URL`)

---

## Quick Reference: Start to Finish

```bash
# 1. Clone
git clone https://github.com/De1m0z/usm-agapay-backend.git
git clone https://github.com/De1m0z/usm-agapay-frontend.git
git clone https://github.com/De1m0z/usm-agapay-deploy.git

# 2. Configure
cd usm-agapay-deploy
cp .env.local.example .env

# 3. Build
docker compose build

# 4. Initialize infrastructure
docker compose up -d sqlserver minio
sleep 20
docker compose --profile setup run --rm db-init
docker compose --profile setup run --rm minio-init

# 5. Initialize application
docker compose run --rm backend-api php artisan migrate --force
docker compose run --rm backend-api php artisan db:seed --force

# 6. Launch
docker compose up -d

# 7. Open
# http://agapay.localhost:8088
```
