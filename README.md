# TaskFlow — Laravel 11 Backend API

REST API backend for the **Task & Project Management System**, built with **Laravel 11**, **MySQL**, and **Laravel Sanctum** authentication with role-based access control (`admin` and `user`).

## Architecture & Highlights

- **Authentication**: Token-based authentication via Laravel Sanctum (`POST /api/auth/register`, `POST /api/auth/login`, `POST /api/auth/logout`, `GET /api/auth/me`).
- **RBAC**: Custom `RoleMiddleware` (`role:admin`) + FormRequest authorization checks.
- **Clean Architecture**: `Controller -> Service -> Eloquent Model`, dedicated `FormRequest` validators, `JsonResource` transformers, and uniform JSON responses via `ApiResponse` trait.
- **Eager Loading**: All list/detail endpoints eager-load `creator`, `assignee`, `closer`, `project`, and aggregate counts (`withCount`) to prevent N+1 queries.
- **Django Overdue Integration**: `OverdueServiceClient` integrates directly with the companion Django Overdue Service for automatic overdue scanning, transition validation, and Admin-only overdue closure (with automatic local fallback when running standalone).

## Test Credentials (Seeded)

| Role | Email | Password |
|------|-------|----------|
| **Admin** | `admin@taskflow.local` | `Admin@1234` |
| **User** | `user@taskflow.local` | `User@1234` |
| **User** | `jane@taskflow.local` | `User@1234` |

## API Endpoints

| Method | Endpoint | Access | Description |
|--------|----------|--------|-------------|
| `GET` | `/api/health` | Public | Health check |
| `POST` | `/api/auth/register` | Public | Register a new user |
| `POST` | `/api/auth/login` | Public | Authenticate and receive Sanctum Bearer token |
| `GET` | `/api/auth/me` | Auth | Get current authenticated user |
| `POST` | `/api/auth/logout` | Auth | Revoke current access token |
| `GET` | `/api/users` | Admin | List users for task assignment |
| `GET` | `/api/projects` | Auth | List projects (Admins see all; Users see projects with assigned tasks) |
| `GET` | `/api/projects/{id}` | Auth | Project details with eager-loaded task list |
| `POST` | `/api/projects` | Admin | Create project |
| `PUT/PATCH` | `/api/projects/{id}` | Admin | Update project |
| `DELETE` | `/api/projects/{id}` | Admin | Delete project |
| `GET` | `/api/tasks` | Admin | View & monitor all tasks (filterable by `project_id`, `status`, `priority`, `assigned_to`) |
| `GET` | `/api/tasks/my` | Auth | View tasks assigned to the logged-in user |
| `POST` | `/api/tasks` | Admin | Create and assign a task |
| `PUT/PATCH` | `/api/tasks/{id}` | Admin | Update task details |
| `PATCH` | `/api/tasks/{id}/status` | Assignee / Admin | Update task status (blocks `OVERDUE -> IN_PROGRESS`) |
| `POST` | `/api/tasks/{id}/close-overdue` | Admin | Close an overdue task (delegates to Django Overdue Service) |
| `POST` | `/api/tasks/sync-overdue` | Admin | Trigger overdue scan via Django Overdue Service |
| `DELETE` | `/api/tasks/{id}` | Admin | Delete a task |

## Local Setup

### Prerequisites
- PHP 8.2+
- Composer 2+
- MySQL 8.0+

### Steps
```bash
cp .env.example .env
composer install
php artisan key:generate
```

Configure your MySQL credentials and `DJANGO_OVERDUE_SERVICE_URL` in `.env`, then run:

```bash
php artisan migrate --seed
php artisan serve --port=8000
```

### Run Automated Tests
```bash
php artisan test
```

## Docker Deployment
```bash
docker build -t taskflow-laravel .
docker run -p 8000:8000 --env-file .env taskflow-laravel
```
