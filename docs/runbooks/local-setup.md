# Deskora Local Setup

## Prerequisites
- PHP 8.3+
- Composer 2.9+
- Node.js 22+
- npm 10+
- SQLite (for quick local test) or PostgreSQL + Redis (production-like)

## Install
1. `cp .env.example .env`
2. `composer install`
3. `npm install`
4. `php artisan key:generate`
5. Set DB in `.env` (SQLite or PostgreSQL)
6. `php artisan migrate --seed`

## Run App
1. Terminal A: `php artisan serve`
2. Terminal B: `npm run dev`
3. Optional queue worker: `php artisan queue:work`

## Build Check
1. `npm run build`
2. `php artisan test`

## Default Access
- Admin account seeded by `AdminSeeder` (check `database/seeders/AdminSeeder.php` and `.env` values).
