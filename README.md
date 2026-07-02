# USM Agapay

**University Service Management Agapay System**

USM Agapay is the official centralized service request platform for all stakeholders at the University of Southern Mindanao. The system enables clients to submit service requests, track progress, communicate with university offices, evaluate services, and receive real-time updates. The platform replaces fragmented request processes and improves accountability, transparency, ARTA compliance, and operational efficiency.

## 🏗️ Architecture Overview

The project uses a split-repository architecture:

*   **[`usm-agapay-backend`](./usm-agapay-backend):** Laravel API backend (PHP 8.3/8.4). Handles business logic, database interactions, authentication, and REST API endpoints.
*   **[`usm-agapay-frontend`](./usm-agapay-frontend):** Vue 3 Single Page Application (SPA). Built with the Composition API, Pinia, Vue Router, Axios, and TailwindCSS.
*   **[`usm-agapay-deploy`](./usm-agapay-deploy):** Docker Compose orchestration and proxy. Used to build images and run the full stack locally.

### Tech Stack
- **Backend:** Laravel (API), PHP 8.3+
- **Frontend:** Vue 3, TailwindCSS, Pinia, Vite
- **Database:** Microsoft SQL Server (2022)
- **Authentication:** Google OAuth, Laravel Sanctum
- **Real-Time:** Laravel Reverb, WebSockets
- **File Storage:** MinIO (S3-Compatible)

## ✨ Key Features

- **Service Centralization:** A single portal for all university service requests.
- **Transparency & Tracking:** Real-time request tracking from submission until completion.
- **Accountability:** Full audit logging of actions performed by university personnel.
- **ARTA Compliance:** Monitoring of deadlines and service performance.
- **Evaluations:** Mandatory feedback system for continuous service improvement.
- **Role-Based Access Control:** Strict authorization models to secure data and prevent unauthorized access.

## 🚀 Getting Started

The recommended way to run the application is using Docker Compose. Please refer to the detailed guide:

👉 **[Docker Setup Guide](DOCKER_SETUP_GUIDE.md)**

### Quick Start Overview
1. Ensure Docker, Docker Compose, and Git are installed.
2. Follow the setup steps in the deployment guide to prepare environment variables.
3. Use the `usm-agapay-deploy` orchestrator to build and spin up the services:
   ```bash
   cd usm-agapay-deploy
   docker compose up -d --build
   ```
4. Access the applications via the Nginx Reverse Proxy (default port `8088`).

## 📚 Documentation

For a deep dive into the system's architecture, roles, and features, see the full implementation plan:
- [Implementation Plan V6.0](USM_Agapay_Implementation_Plan_V6.md)
- [Project Tasks](USM_Agapay_tasks_v3.md)

---
*Client: University of Southern Mindanao*
