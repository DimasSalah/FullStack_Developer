# Task Management Platform

Full-stack technical assessment project built with Laravel for the backend API and Nuxt/Vue for the frontend dashboard. The system covers authentication, task CRUD, private file attachments, comments, queue jobs, and Server-Sent Events for live task refreshes.

## Stack

- Backend: Laravel 13, PHP 8.3, MySQL, database queue, private local storage
- Frontend: Nuxt 4, Vue 3, Pinia, Tailwind CSS, lucide icons
- Auth: Bearer JWT with database-backed token revocation
- Realtime: Server-Sent Events via `/api/tasks/stream`

## Features

- Login, logout, and current-user endpoints
- Task dashboard with create, update, delete, pagination, filtering, search, and sorting
- Drag-and-drop attachment upload with progress indicators
- Secure file validation for images, documents, CSV/text, MP4, and WebM up to 50MB
- Queued attachment processing for image thumbnails and scan status simulation
- Task comments with periodic refresh while editing a task
- Background jobs for assignment notification, bulk status updates, attachment processing, and CSV export
- MySQL schema and seeder with 5 users, 15 tasks, and 10 comments

## Project Structure

```text
project-root/
├── backend/
│   ├── app/
│   ├── config/
│   ├── database/
│   ├── routes/
│   └── tests/
├── frontend/
│   ├── app/
│   ├── public/
│   └── types/
├── README.md
└── documentation/
    ├── api-docs/
    │   └── openapi.yaml
    ├── architecture.md
    └── setup-guide.md
```

## Sample Credentials

All seeded users use password `password`.

- `admin@example.com`
- `manager@example.com`
- `backend@example.com`
- `frontend@example.com`
- `qa@example.com`

## Quick Setup

Create the MySQL databases first:

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS task_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -e "CREATE DATABASE IF NOT EXISTS task_management_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Backend:

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan queue:work
php artisan serve
```

Frontend:

```bash
cd frontend
npm install
cp .env.example .env
npm run dev
```

Set `NUXT_PUBLIC_API_BASE` to the Laravel API base URL, for example `http://127.0.0.1:8000/api`.

## Tests

```bash
cd backend
php artisan test
```

```bash
cd frontend
npm run build
```

## Documentation

- API documentation: `documentation/api-docs/openapi.yaml`
- Architecture notes: `documentation/architecture.md`
- Setup and deployment guide: `documentation/setup-guide.md`
