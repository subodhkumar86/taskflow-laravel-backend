# Task & Project Management API (Laravel)

Backend REST API for the Task & Project Management System built with Laravel 12, Sanctum, and MySQL.

## Features
- Sanctum token auth (`register`, `login`, `me`, `logout`)
- Role-based access control (`admin` and `user`)
- Project CRUD (Admin) and scoped project viewing (User)
- Task creation, assignment, editing, filtering, and status updates
- Integration with the Django Overdue Service via `OverdueServiceClient` (falls back to local DB enforcement if running standalone)

## Seeded Accounts
- Admin: `admin@taskflow.local` / `Admin@1234`
- User: `user@taskflow.local` / `User@1234`
- User: `priya@taskflow.local` / `User@1234`

## Setup

```bash
cp .env.example .env
composer install
php artisan key:generate
```

Update your MySQL credentials and `DJANGO_OVERDUE_SERVICE_URL` in `.env`, then run:

```bash
php artisan migrate --seed
php artisan serve --port=8000
```

## Tests

```bash
php artisan test
```

## Endpoints

| Method | Route | Role | Notes |
|---|---|---|---|
| GET | `/api/health` | Public | Health check |
| POST | `/api/auth/register` | Public | Create account |
| POST | `/api/auth/login` | Public | Returns Sanctum token |
| GET | `/api/auth/me` | Auth | Current user |
| POST | `/api/auth/logout` | Auth | Revoke token |
| GET | `/api/users` | Admin | Assignable users |
| GET | `/api/projects` | Auth | All projects (Admin) / assigned projects (User) |
| GET | `/api/projects/{id}` | Auth | Project details + tasks |
| POST / PUT / DELETE | `/api/projects` | Admin | Manage projects |
| GET | `/api/tasks` | Admin | All tasks with filters |
| GET | `/api/tasks/my` | Auth | Logged-in user's tasks |
| POST / PUT / DELETE | `/api/tasks` | Admin | Create, edit, delete tasks |
| PATCH | `/api/tasks/{id}/status` | Assignee / Admin | Update task status |
| POST | `/api/tasks/{id}/close-overdue` | Admin | Close an overdue task |
| POST | `/api/tasks/sync-overdue` | Admin | Trigger Django overdue sync |
