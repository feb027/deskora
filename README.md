# Deskora

Deskora is a portfolio-grade IT operations app built as a modular Laravel monolith.

## MVP Features
- Ticketing lifecycle
- Two-level approvals (L1 + L2)
- SLA timer + dashboard
- Asset inventory + assignment history
- RBAC (`admin`, `technician`, `user`)
- Async PDF/Excel export jobs

## Tech Stack
- Laravel 12 + PHP 8.3
- Inertia + React + TypeScript
- PostgreSQL + Redis (production target)
- SQLite supported for local tests
- Spatie Permission, Laravel Excel, DomPDF

## Project Structure
- `app/Domain/*` domain logic and invariants
- `app/Application/*` orchestration workflows
- `app/Infrastructure/*` queue/export infrastructure
- `resources/js/modules/*` frontend modules by domain

## Quick Start
1. `cp .env.example .env`
2. `composer install`
3. `npm install`
4. `php artisan key:generate`
5. `php artisan migrate --seed`
6. `php artisan serve`
7. `npm run dev`

## Verification
- `php artisan test`
- `npm run build`
- `php artisan queue:work --once`
- `php artisan test --coverage --min=80`

## Runbooks
- Local setup: `docs/runbooks/local-setup.md`
- QA checklist: `docs/runbooks/qa-checklist.md`

## Notes
- Public self-registration is disabled.
- User provisioning is admin-only.
- Current target is local-first; VPS deployment is next phase.
