# Deskora MVP Implementation Plan

> **For agentic workers:** REQUIRED: Use superpowers:subagent-driven-development (if subagents available) or superpowers:executing-plans to implement this plan. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build Deskora MVP end-to-end with ticketing, 2-level approvals, SLA engine/dashboard, asset management, RBAC, and async PDF/Excel exports.

**Architecture:** Implement a modular Laravel monolith with domain-first boundaries in `app/Domain/*` and matching frontend modules in `resources/js/modules/*`. Orchestrate cross-domain behavior in `app/Application/*` and keep infrastructure concerns (queue/export/scheduler) in `app/Infrastructure/*`. Deliver in wave-based chunks with explicit test and review gates.

**Tech Stack:** Laravel 12, PHP 8.3, Inertia + React + TypeScript, PostgreSQL, Redis, Pest, spatie/laravel-permission, maatwebsite/excel, barryvdh/laravel-dompdf

---

## File Structure Map (Planned)

- `app/Domain/Shared/` - enums, error DTOs, shared contracts.
- `app/Domain/Users/` - admin user provisioning and role assignment.
- `app/Domain/Tickets/` - ticket aggregate, transitions, activity log.
- `app/Domain/Approvals/` - approval policy + request/decision flows.
- `app/Domain/SLA/` - policy + timeline + breach operations.
- `app/Domain/Assets/` - inventory and assignment/link history.
- `app/Domain/Reporting/` - export jobs and reporting queries.
- `app/Application/Workflows/` - orchestration use-cases between domains.
- `app/Infrastructure/Queue/` - queued jobs for exports/cleanup.
- `app/Infrastructure/Exports/` - Excel/PDF renderers and serializers.
- `resources/js/modules/*` - frontend modules mapped by domain.
- `tests/Feature/*` + `tests/Unit/*` - domain-aligned tests.

## Chunk 1: Foundation and Core Skeleton

Skills for this chunk: `@test-driven-development`, `@find-docs`, `@verification-before-completion`, `@requesting-code-review`.

### Task 1: Bootstrap Laravel App in Existing Repo

**Files:**
- Create: `artisan`, `composer.json`, `package.json`, `app/*`, `bootstrap/*`, `config/*`, `database/*`, `public/*`, `resources/*`, `routes/*`, `tests/*` (Laravel scaffold)
- Modify: `.gitignore`
- Preserve: `docs/superpowers/specs/2026-04-07-deskora-design.md`

- [ ] **Step 1: Scaffold framework in temporary directory**

Run:
```bash
TMP_LARAVEL_DIR="$(mktemp -d /tmp/deskora-laravel-XXXXXX)"
composer create-project laravel/laravel:^12.0 "$TMP_LARAVEL_DIR"
```
Expected: Laravel skeleton created in a unique temp directory.

- [ ] **Step 2: Copy scaffold into repository root**

Run:
```bash
rsync -a --exclude '.git' --exclude 'docs' "$TMP_LARAVEL_DIR"/ ./
```
Expected: Laravel app files appear in repo root while `docs/` remains intact.

- [ ] **Step 3: Configure `.gitignore` for Laravel + project artifacts**

```gitignore
/vendor
/node_modules
/.env
/.env.*
!/.env.example
/storage/*.key
/storage/logs/*.log
/bootstrap/cache/*.php
/.phpunit.result.cache
/public/build
/public/hot
/.worktrees
/worktrees
```

- [ ] **Step 4: Run baseline checks**

Run:
```bash
php artisan test
```
Expected: Laravel default tests pass.

- [ ] **Step 5: Commit scaffold**

Run:
```bash
git add .
git commit -m "chore: bootstrap laravel application skeleton for deskora"
```

### Task 2: Install Core Dependencies and Environment Defaults

**Files:**
- Modify: `composer.json`, `package.json`, `.env.example`, `config/database.php`, `config/queue.php`, `config/cache.php`
- Create: `docker-compose.yml`, `Makefile`
- Test: `tests/Feature/Infrastructure/EnvironmentBootTest.php`

- [ ] **Step 1: Write failing environment boot test**

```php
<?php

use Tests\TestCase;

uses(TestCase::class);

it('keeps deterministic postgres and redis defaults in source config', function () {
    $previousDb = getenv('DB_CONNECTION');
    $previousQueue = getenv('QUEUE_CONNECTION');
    $previousCache = getenv('CACHE_STORE');

    putenv('DB_CONNECTION');
    putenv('QUEUE_CONNECTION');
    putenv('CACHE_STORE');
    unset($_ENV['DB_CONNECTION'], $_SERVER['DB_CONNECTION'], $_ENV['QUEUE_CONNECTION'], $_SERVER['QUEUE_CONNECTION'], $_ENV['CACHE_STORE'], $_SERVER['CACHE_STORE']);

    $databaseConfig = require config_path('database.php');
    $queueConfig = require config_path('queue.php');
    $cacheConfig = require config_path('cache.php');

    expect($databaseConfig['default'])->toBe('pgsql');
    expect($queueConfig['default'])->toBe('redis');
    expect($cacheConfig['default'])->toBe('redis');

    if ($previousDb !== false) putenv("DB_CONNECTION={$previousDb}");
    if ($previousQueue !== false) putenv("QUEUE_CONNECTION={$previousQueue}");
    if ($previousCache !== false) putenv("CACHE_STORE={$previousCache}");
});
```

Run:
```bash
php artisan test tests/Feature/Infrastructure/EnvironmentBootTest.php -v
```
Expected: FAIL because source config defaults still use framework defaults.

- [ ] **Step 2: Install backend/frontend packages and scaffold Inertia auth stack**

Run:
```bash
composer require spatie/laravel-permission maatwebsite/excel barryvdh/laravel-dompdf
composer require inertiajs/inertia-laravel
composer require laravel/breeze --dev
php artisan breeze:install react --typescript --no-interaction
npm install @inertiajs/react @inertiajs/vite-plugin react react-dom typescript @types/react @types/react-dom
```
Expected: dependencies installed, Inertia middleware/root view generated, React/TS auth pages scaffolded.

- [ ] **Step 3: Apply `.env.example` defaults (atomic)**

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=deskora
DB_USERNAME=deskora
DB_PASSWORD=deskora

QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
CACHE_STORE=redis
```

- [ ] **Step 4: Update `config/database.php` default and pgsql connection**

```php
'default' => env('DB_CONNECTION', 'pgsql'),
```

- [ ] **Step 5: Update `config/queue.php` default**

```php
'default' => env('QUEUE_CONNECTION', 'redis'),
```

- [ ] **Step 6: Update `config/cache.php` default**

```php
'default' => env('CACHE_STORE', 'redis'),
```

- [ ] **Step 7: Add `docker-compose.yml` for postgres + redis**

```yaml
services:
  postgres:
    image: postgres:16
    environment:
      POSTGRES_DB: deskora
      POSTGRES_USER: deskora
      POSTGRES_PASSWORD: deskora
    ports: ["5432:5432"]
  redis:
    image: redis:7
    ports: ["6379:6379"]
```

- [ ] **Step 8: Add `Makefile` shortcuts**

```makefile
up:
	docker compose up -d

down:
	docker compose down

test:
	php artisan test
```

- [ ] **Step 9: Verify environment defaults and infra files**

Run:
```bash
php artisan test tests/Feature/Infrastructure/EnvironmentBootTest.php -v
docker compose config
test -f resources/js/app.tsx
test -f app/Http/Middleware/HandleInertiaRequests.php
php artisan route:list | rg "login|register"
```
Expected: test PASS, compose config resolves, Inertia files exist, and auth routes are registered.

- [ ] **Step 10: Commit dependency and config baseline**

```bash
git add composer.json composer.lock package.json package-lock.json .env.example config/database.php config/queue.php config/cache.php docker-compose.yml Makefile tests/Feature/Infrastructure/EnvironmentBootTest.php
git commit -m "chore: configure postgres redis inertia stack and core dependencies"
```

### Task 3: Create Domain Skeleton and Shared Contracts

**Files:**
- Create: `app/Domain/{Shared,Users,Tickets,Approvals,SLA,Assets,Reporting}/.gitkeep`
- Create: `app/Domain/Shared/Enums/{TicketStatus.php,ApprovalState.php,SlaTimelineState.php,AssetStatus.php,ExportJobStatus.php}`
- Create: `app/Domain/Shared/Errors/DomainError.php`
- Test: `tests/Unit/Shared/EnumContractTest.php`

- [ ] **Step 1: Write failing enum contract test**

```php
<?php

use App\Domain\Shared\Enums\ApprovalState;
use App\Domain\Shared\Enums\AssetStatus;
use App\Domain\Shared\Enums\ExportJobStatus;
use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Shared\Errors\DomainError;

it('keeps canonical ticket status values', function () {
    expect(array_map(fn ($c) => $c->value, TicketStatus::cases()))
        ->toBe(['new','triaged','approval_l1','approval_l2','in_progress','waiting_user','waiting_vendor','resolved','closed','rejected','reopened']);
});

it('keeps canonical non-ticket enums', function () {
    expect(array_map(fn ($c) => $c->value, ApprovalState::cases()))->toBe(['pending_l1','pending_l2','approved','rejected','cancelled']);
    expect(array_map(fn ($c) => $c->value, SlaTimelineState::cases()))->toBe(['active','paused','completed','breached']);
    expect(array_map(fn ($c) => $c->value, AssetStatus::cases()))->toBe(['in_stock','in_use','maintenance','retired']);
    expect(array_map(fn ($c) => $c->value, ExportJobStatus::cases()))->toBe(['queued','processing','completed','failed','expired']);
});

it('keeps domain error contract fields', function () {
    $error = new DomainError('VALIDATION_FAILED', 'invalid payload', ['field' => 'title']);
    expect($error->code)->toBe('VALIDATION_FAILED');
    expect($error->message)->toBe('invalid payload');
    expect($error->details)->toBe(['field' => 'title']);
});
```

Run:
```bash
php artisan test tests/Unit/Shared/EnumContractTest.php -v
```
Expected: FAIL (enum missing).

- [ ] **Step 2: Add domain skeleton directories**

Run:
```bash
mkdir -p app/Domain/{Shared,Users,Tickets,Approvals,SLA,Assets,Reporting}
mkdir -p app/Application/Workflows app/Infrastructure/{Queue,Exports}
mkdir -p resources/js/modules/{tickets,approvals,sla,assets,reporting,shared}
touch app/Domain/Shared/.gitkeep app/Domain/Users/.gitkeep app/Domain/Tickets/.gitkeep app/Domain/Approvals/.gitkeep app/Domain/SLA/.gitkeep app/Domain/Assets/.gitkeep app/Domain/Reporting/.gitkeep app/Application/Workflows/.gitkeep app/Infrastructure/Queue/.gitkeep app/Infrastructure/Exports/.gitkeep resources/js/modules/tickets/.gitkeep resources/js/modules/approvals/.gitkeep resources/js/modules/sla/.gitkeep resources/js/modules/assets/.gitkeep resources/js/modules/reporting/.gitkeep resources/js/modules/shared/.gitkeep
```
Expected: domain, application, infrastructure, and frontend module skeleton directories exist with tracked `.gitkeep` files.

- [ ] **Step 3: Add `TicketStatus` and `ApprovalState` enums**

```php
<?php
namespace App\Domain\Shared\Enums;

enum TicketStatus: string
{
    case NEW = 'new';
    case TRIAGED = 'triaged';
    case APPROVAL_L1 = 'approval_l1';
    case APPROVAL_L2 = 'approval_l2';
    case IN_PROGRESS = 'in_progress';
    case WAITING_USER = 'waiting_user';
    case WAITING_VENDOR = 'waiting_vendor';
    case RESOLVED = 'resolved';
    case CLOSED = 'closed';
    case REJECTED = 'rejected';
    case REOPENED = 'reopened';
}
```

```php
<?php
namespace App\Domain\Shared\Enums;

enum ApprovalState: string
{
    case PENDING_L1 = 'pending_l1';
    case PENDING_L2 = 'pending_l2';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case CANCELLED = 'cancelled';
}
```

- [ ] **Step 4: Add `SlaTimelineState` and `AssetStatus` enums**

```php
<?php
namespace App\Domain\Shared\Enums;

enum SlaTimelineState: string
{
    case ACTIVE = 'active';
    case PAUSED = 'paused';
    case COMPLETED = 'completed';
    case BREACHED = 'breached';
}
```

```php
<?php
namespace App\Domain\Shared\Enums;

enum AssetStatus: string
{
    case IN_STOCK = 'in_stock';
    case IN_USE = 'in_use';
    case MAINTENANCE = 'maintenance';
    case RETIRED = 'retired';
}
```

- [ ] **Step 5: Add `ExportJobStatus` enum**

```php
<?php
namespace App\Domain\Shared\Enums;

enum ExportJobStatus: string
{
    case QUEUED = 'queued';
    case PROCESSING = 'processing';
    case COMPLETED = 'completed';
    case FAILED = 'failed';
    case EXPIRED = 'expired';
}
```

- [ ] **Step 6: Add `DomainError` contract**

```php
<?php
namespace App\Domain\Shared\Errors;

final class DomainError
{
    public function __construct(
        public string $code,
        public string $message,
        public array $details = []
    ) {}
}
```

- [ ] **Step 7: Re-run unit test**

Run:
```bash
php artisan test tests/Unit/Shared/EnumContractTest.php -v
```
Expected: PASS.

- [ ] **Step 8: Commit skeleton**

```bash
git add app/Domain app/Application app/Infrastructure resources/js/modules tests/Unit/Shared/EnumContractTest.php
git commit -m "feat: add modular domain skeleton and shared enum contracts"
```

### Chunk 1 Verification Gate

- [ ] **Step 1: Run chunk-1 test gate**

Run:
```bash
php artisan test tests/Feature/Infrastructure/EnvironmentBootTest.php tests/Unit/Shared/EnumContractTest.php -v
php artisan route:list | rg "login|register"
test -f resources/js/app.tsx
test -f app/Application/Workflows/.gitkeep
test -f app/Infrastructure/Queue/.gitkeep
test -f app/Infrastructure/Exports/.gitkeep
test -f resources/js/modules/tickets/.gitkeep
test -f resources/js/modules/approvals/.gitkeep
test -f resources/js/modules/sla/.gitkeep
test -f resources/js/modules/assets/.gitkeep
test -f resources/js/modules/reporting/.gitkeep
test -f resources/js/modules/shared/.gitkeep
```
Expected: all checks PASS.

