# USM Agapay Deploy

Deployment and Docker Compose orchestration for USM Agapay — a service request and ticket management system for the University of Southern Mindanao.

This repository expects the app repositories to sit beside it:

```text
Projects/
  usm-agapay-backend/
  usm-agapay-frontend/
  usm-agapay-deploy/       ← you are here
```

## 📖 Full Setup Guide

**→ [Docker Setup Guide](docs/DOCKER_SETUP_GUIDE.md)** — Complete tutorial with prerequisites, step-by-step setup, development workflows, troubleshooting, and production deployment.

## Quick Start

```bash
# 1. Copy environment file
cp .env.local.example .env

# 2. Build images
docker compose build

# 3. Start infrastructure
docker compose up -d sqlserver minio
sleep 20

# 4. Initialize database and storage
docker compose --profile setup run --rm db-init
docker compose --profile setup run --rm minio-init

# 5. Run migrations and seed demo users
docker compose run --rm backend-api php artisan migrate --force
docker compose run --rm backend-api php artisan db:seed --force

# 6. Start everything
docker compose up -d
```

## Local URLs

| URL                                  | Service          |
|--------------------------------------|------------------|
| http://agapay.localhost:8088         | Frontend         |
| http://agapay-api.localhost:8088     | Backend API      |
| http://agapay-ws.localhost:8088      | Reverb WebSocket |
| http://localhost:9001                | MinIO Console    |

## Demo Users

| Email                        | Password   | Role          |
|------------------------------|------------|---------------|
| `client1@email.test`        | `password` | Client        |
| `client2@email.test`        | `password` | Client        |
| `aro.staff@email.test`      | `password` | ARO Staff     |
| `icto.staff@email.test`     | `password` | ICTO Staff    |
| `aro.admin@email.test`      | `password` | ARO Office Admin |
| `icto.admin@email.test`     | `password` | ICTO Office Admin |
| `system.admin@email.test`   | `password` | System Admin  |

## Operations

```bash
docker compose ps                                          # Service status
docker compose logs -f backend-api                         # Follow API logs
docker compose --profile test run --rm backend-test        # Run backend tests
docker compose exec backend-api php artisan migrate        # Run migrations
docker compose down                                        # Stop (keep data)
docker compose down -v                                     # Stop + delete data
```

## Production

```bash
cp .env.production.example .env
# Edit .env with real secrets and domains
# Update proxy/nginx.conf with production hostnames
# See docs/DOCKER_SETUP_GUIDE.md for full details
```

> **Important:** never copy `docker-compose.override.yml` (the Vite dev-server
> override) to a production server — Docker Compose auto-loads it and would
> run the slow dev server instead of the optimized production build. On the
> server, always start the stack explicitly without it:

```bash
docker compose -f docker-compose.yml up -d --build
```

## Notes

- This first deployment topology uses Docker Compose for on-premise operations.
- TLS certificate automation is intentionally left to ICT policy. Add real certificates under `proxy/certs` or replace the proxy with the university standard reverse proxy.
- SQL Server and MinIO persistent data are stored in Docker volumes.
- Backup and restore runbooks must be completed before go-live (see `backups/README.md`).
