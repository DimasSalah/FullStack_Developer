# Task Management Backend

Laravel 13 backend for the full-stack assessment.

## Features

- JWT login, logout, and current user endpoint
- Task CRUD with pagination, filtering, search, and sorting
- Private file attachments with validation, versioning, thumbnail job, and scan simulation
- Task comments
- Queue jobs for assignment notifications, bulk updates, file processing, and CSV export
- SSE snapshot endpoint for task updates
- MySQL schema file and seeded sample data

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Run queue workers:

```bash
php artisan queue:work
```

Run tests:

```bash
php artisan test
```

Sample login:

```json
{
  "email": "admin@example.com",
  "password": "password"
}
```

## API

OpenAPI docs live at `documentation/api-docs/openapi.yaml`.

Main endpoints:

- `POST /api/auth/login`
- `POST /api/auth/logout`
- `GET /api/auth/me`
- `GET /api/tasks`
- `POST /api/tasks`
- `PUT /api/tasks/{id}`
- `DELETE /api/tasks/{id}`
- `POST /api/tasks/{id}/attachments`
- `GET /api/attachments/{id}/download`
- `DELETE /api/attachments/{id}`
- `GET /api/tasks/{id}/comments`
- `POST /api/tasks/{id}/comments`
- `GET /api/tasks/stream`

## Docs

- `database/schema.sql`
- `documentation/architecture.md`
- `documentation/setup-guide.md`
