# Setup Guide

## Requirements

- PHP 8.3+
- Composer
- MySQL 8+ or compatible MariaDB
- Node.js 20+
- npm

## Database

Create the application and test databases:

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS task_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -e "CREATE DATABASE IF NOT EXISTS task_management_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

The backend `.env.example` is configured for MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=task_management
DB_USERNAME=root
DB_PASSWORD=
```

## Backend Setup

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan queue:work
```

Run the API server in another terminal:

```bash
cd backend
php artisan serve
```

Default API URL when using `php artisan serve` is `http://127.0.0.1:8000/api`.

## Seeded Accounts

All seeded accounts use password `password`.

- `admin@example.com`
- `manager@example.com`
- `backend@example.com`
- `frontend@example.com`
- `qa@example.com`

The seeder creates at least 5 users, 15 tasks, and 10 task comments.

## Frontend Setup

```bash
cd frontend
npm install
cp .env.example .env
```

Set the API base URL:

```env
NUXT_PUBLIC_API_BASE=http://127.0.0.1:8000/api
```

Start Nuxt:

```bash
npm run dev
```

## Testing

Backend tests use the `task_management_test` MySQL database from `phpunit.xml`.

```bash
cd backend
php artisan test
```

Frontend build verification:

```bash
cd frontend
npm run build
```

## Deployment Guide

- Provision a MySQL database and update backend environment variables.
- Set `APP_ENV=production`, `APP_DEBUG=false`, and a generated `APP_KEY`.
- Run `composer install --no-dev --optimize-autoloader`.
- Run `php artisan migrate --force`.
- Run `php artisan config:cache` and `php artisan route:cache`.
- Keep a queue worker running with `php artisan queue:work --tries=3`.
- Build the Nuxt frontend with `npm run build`.
- Set `NUXT_PUBLIC_API_BASE` to the production Laravel API URL.
