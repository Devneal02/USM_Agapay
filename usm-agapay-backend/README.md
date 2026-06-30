# USM Agapay Backend

Laravel API backend for the USM Agapay service request and ticket management system.

This repository owns:

- REST API routes
- Google OAuth callbacks and Sanctum token issuance
- Microsoft SQL Server migrations and seeders
- Queue jobs and scheduled jobs
- Reverb/WebSocket events
- MinIO/S3 file storage integration
- Audit, ARTA, evaluation, reporting, office, user, and ticket domains

The Vue frontend lives in a separate repository and communicates with this backend through `VITE_API_URL`.

## Local Docker Setup

```bash
cp .env.example .env
docker compose build app
docker compose up -d sqlserver minio
docker compose run --rm minio-init
docker compose run --rm db-init
docker compose run --rm app php artisan migrate --force
docker compose up -d app
```

The API is available at:

```text
http://localhost:8000
```

## Required Frontend/Auth Env

For local frontend development:

```text
FRONTEND_URL=http://localhost:5173
CORS_ALLOWED_ORIGINS=http://localhost:5173
GOOGLE_REDIRECT_URI=http://localhost:8000/api/auth/google/callback
```

For production, set these to the real domains:

```text
FRONTEND_URL=https://agapay.usm.edu.ph
CORS_ALLOWED_ORIGINS=https://agapay.usm.edu.ph
GOOGLE_REDIRECT_URI=https://agapay-api.usm.edu.ph/api/auth/google/callback
```

## Useful Commands

```bash
docker compose run --rm app php artisan test
docker compose run --rm app php artisan migrate:fresh --seed
docker compose logs -f app
docker compose down
```

## Notes

- Host PHP does not need `pdo_sqlsrv` when using Docker.
- The backend should not serve Vue routes in the split architecture.
- The production deployment should be managed by the separate deploy repository.
