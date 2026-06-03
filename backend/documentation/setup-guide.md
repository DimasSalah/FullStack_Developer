# Setup Guide

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan queue:work
php artisan serve
```

Sample users use password `password`.

- `admin@example.com`
- `manager@example.com`
- `backend@example.com`
- `frontend@example.com`
- `qa@example.com`

Run tests:

```bash
php artisan test
```
