# USM Agapay

**University Ticketing System**

For production, follow the [first system administrator setup](docs/production-admin-bootstrap.md). The Docker quick start below seeds demo data and is for development only.

USM Agapay is the official centralized service request platform for all stakeholders at the University of Southern Mindanao. The system enables clients to submit service requests, track progress, communicate with university offices, evaluate services, and receive real-time updates. The platform replaces fragmented request processes and improves accountability, transparency, ARTA compliance, and operational efficiency.

## 🏗️ Architecture Overview

The project uses a monorepo approach with a split-repository architecture pattern, separated into three primary directories:

*   **[`usm-agapay-backend`](./usm-agapay-backend):** Laravel API backend (PHP 8.3+). Handles business logic, database interactions, authentication, and REST API endpoints.
*   **[`usm-agapay-frontend`](./usm-agapay-frontend):** Vue 3 Single Page Application (SPA). Built with the Composition API, Pinia, Vue Router, Axios, and TailwindCSS v4.
*   **[`usm-agapay-deploy`](./usm-agapay-deploy):** Docker Compose orchestration and proxy. Used to build images and run the full stack locally.

### Tech Stack
- **Backend:** Laravel (API), PHP 8.3+
- **Frontend:** Vue 3, TailwindCSS, Pinia, Vite
- **Database:** Microsoft SQL Server (2022)
- **Authentication:** Google OAuth, Laravel Sanctum
- **Real-Time:** Laravel Reverb, WebSockets
- **File Storage:** MinIO (S3-Compatible)

## ✨ Key Features

- **Role-Based Dashboards:** Dedicated dashboards for Clients, Staff, Executives, and Office Admins tailored to their respective responsibilities.
- **Service Centralization:** A single portal for all university service requests across various departments.
- **Transparency & Tracking:** Real-time request tracking from submission until completion with status pills and dynamic timelines.
- **Real-Time Communication:** Live updates and WebSocket-powered discussions on tickets via Laravel Reverb.
- **Accountability:** Full audit logging of actions performed by university personnel.
- **ARTA Compliance:** Monitoring of service deadlines, processing times, and overall performance.
- **Evaluations:** Mandatory feedback system and dynamic forms for continuous service improvement.

## 🚀 Getting Started

The recommended way to run the application is using Docker Compose. A full local development environment is provided out of the box.

### Prerequisites
- Docker & Docker Compose
- Git
- Node.js (for local frontend dev without Docker)

### Quick Start (Docker)

1. Clone the repository and configure your environment variables:
   ```bash
   # In the root, copy the environment examples for frontend and backend
   cd usm-agapay-backend
   cp .env.example .env
   cd ../usm-agapay-frontend
   cp .env.example .env
   cd ..
   ```
2. Navigate to the deployment directory and spin up the services:
   ```bash
   cd usm-agapay-deploy
   docker compose up -d --build
   ```
3. Initialize the database and MinIO storage (run these inside the `usm-agapay-deploy` folder):
   ```bash
   docker compose run --rm minio-init
   docker compose run --rm db-init
   docker compose run --rm app php artisan migrate:fresh --seed
   ```
4. Access the applications via the Nginx Reverse Proxy:
   - **Frontend:** `http://localhost:8088` (or `http://localhost:5173` if running Vite locally)
   - **Backend API:** `http://localhost:8000`

For a more detailed deployment walkthrough, refer to the 👉 **[Docker Setup Guide](DOCKER_SETUP_GUIDE.md)**.

## 💻 Local Development Workflow

If you prefer to run the frontend locally for HMR (Hot Module Replacement):

**1. Start the Backend (Docker):**
```bash
cd usm-agapay-deploy
docker compose up -d sqlserver minio app
```

**2. Start the Frontend (Local Node):**
```bash
cd usm-agapay-frontend
npm install
npm run dev
```

Ensure your `usm-agapay-frontend/.env` is pointing to the Docker backend:
```env
VITE_API_URL=http://localhost:8000/api
```

## 🔐 Authentication Flow

Google OAuth is backend-owned:
1. Frontend calls `GET /api/auth/google/redirect`.
2. Backend redirects to Google.
3. Google redirects back to backend.
4. Backend redirects to `/auth/callback?code=...` on the frontend.
5. Frontend exchanges the code through `POST /api/auth/token`.

Make sure your backend `.env` is configured with the correct Google OAuth credentials and redirect URIs.

## 📚 Documentation

For a deep dive into the system's architecture, roles, and features, see the full implementation plans:
- [Implementation Plan V6.0](USM_Agapay_Implementation_Plan_V6.md)
- [Project Tasks](USM_Agapay_tasks_v3.md)

---
*Developed for the University of Southern Mindanao.*
