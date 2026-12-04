# My Graduation Journey — Laravel REST API (`backend/`)

Private single-owner Laravel 13 REST API powering **My Graduation Journey**.

## Local Setup

```bash
cd backend
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed --class=SiteSettingsSeeder
php artisan storage:link
php artisan app:provision-owner
php artisan serve
```

## Verification & Code Style

```bash
cd backend
php vendor/bin/pint --test
php artisan test
```

## Documentation

See the repository root [README.md](../README.md) and [`docs/`](../docs/) for full architecture, API contracts, database schema, security controls, testing, and deployment instructions.
