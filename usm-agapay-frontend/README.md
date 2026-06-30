# USM Agapay Frontend

Standalone Vue 3 SPA for USM Agapay.

## Local Development

```bash
cp .env.example .env
npm install
npm run dev
```

Default local backend:

```text
VITE_API_URL=http://localhost:8000/api
```

## Production Build

```bash
npm run build
```

The Docker image builds the Vue app and serves the static files with Nginx.

## OAuth

Google OAuth remains backend-owned:

1. Frontend calls `GET /api/auth/google/redirect`.
2. Backend redirects to Google.
3. Google redirects back to backend.
4. Backend redirects to `/auth/callback?code=...` on this frontend.
5. Frontend exchanges the code through `POST /api/auth/token`.

