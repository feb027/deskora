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

## Chunk 2: Users, RBAC, and Ticket Core

Skills for this chunk: `@test-driven-development`, `@verification-before-completion`, `@requesting-code-review`.

### Task 4: Implement Admin-Only User Provisioning and RBAC Seed

**Files:**
- Create: `database/migrations/*_create_organizations_table.php`
- Create: `database/migrations/*_alter_users_add_organization_and_is_active.php`
- Create: `database/seeders/{RolePermissionSeeder.php,AdminSeeder.php}`
- Create: `app/Domain/Users/Actions/CreateUserByAdmin.php`
- Create: `app/Http/Controllers/Admin/UserManagementController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Auth/AdminCreatesUserTest.php`, `tests/Feature/Auth/UserProvisioningAuthorizationTest.php`

- [ ] **Step 1: Write failing feature tests for admin-only user creation**

Run:
```bash
php artisan test tests/Feature/Auth/AdminCreatesUserTest.php tests/Feature/Auth/UserProvisioningAuthorizationTest.php -v
```
Expected: FAIL (controller/action missing).

- [ ] **Step 2: Implement role/permission seed and admin user seed**

```php
Permission::findOrCreate('users.create');
Permission::findOrCreate('users.assign_role');
Role::findOrCreate('admin')->givePermissionTo(['users.create','users.assign_role']);
Role::findOrCreate('technician');
Role::findOrCreate('user');
```

- [ ] **Step 2.5: Add tenant-ready user schema constraints**

```php
Schema::create('organizations', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('timezone')->default('Asia/Bangkok');
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});

Schema::table('users', function (Blueprint $table) {
    $table->foreignId('organization_id')->nullable(false)->after('id');
    $table->boolean('is_active')->default(true)->after('password');
    $table->dropUnique(['email']);
    $table->unique(['organization_id', 'email']);
});
```

- [ ] **Step 3: Implement `CreateUserByAdmin` action and controller endpoint**

```php
public function __invoke(array $payload): User
{
    Gate::authorize('users.create');
    return DB::transaction(function () use ($payload) {
        $user = User::create([...]);
        $user->assignRole($payload['role']);
        return $user;
    });
}
```

- [ ] **Step 4: Run targeted tests**

Run:
```bash
php artisan test tests/Feature/Auth/AdminCreatesUserTest.php tests/Feature/Auth/UserProvisioningAuthorizationTest.php -v
```
Expected: PASS.

- [ ] **Step 5: Commit users/RBAC foundation**

```bash
git add database/seeders database/migrations app/Domain/Users app/Http/Controllers/Admin routes/web.php tests/Feature/Auth
git commit -m "feat: implement admin-only user provisioning and baseline rbac"
```

### Task 5: Implement Ticket Schema and Lifecycle Guards

**Files:**
- Create: `database/migrations/*_create_tickets_and_activities_tables.php`
- Create: `app/Domain/Tickets/Models/{Ticket.php,TicketActivity.php}`
- Create: `app/Domain/Tickets/Policies/TicketTransitionPolicy.php`
- Create: `app/Domain/Tickets/Actions/{CreateTicket.php,UpdateTicket.php,AssignTicket.php,TransitionTicketStatus.php}`
- Create: `app/Http/Controllers/Tickets/{TicketController.php,TicketTransitionController.php}`
- Create: `app/Http/Requests/Tickets/{StoreTicketRequest.php,UpdateTicketRequest.php,TransitionTicketRequest.php}`
- Modify: `routes/web.php`
- Test: `tests/Feature/Tickets/TicketLifecycleTransitionTest.php`
- Test: `tests/Feature/Tickets/TicketCrudTest.php`
- Test: `tests/Unit/Tickets/TicketTransitionGuardTest.php`

- [ ] **Step 1: Write failing lifecycle tests**

Run:
```bash
php artisan test tests/Feature/Tickets/TicketLifecycleTransitionTest.php tests/Feature/Tickets/TicketCrudTest.php tests/Unit/Tickets/TicketTransitionGuardTest.php -v
```
Expected: FAIL.

- [ ] **Step 2: Implement schema and lifecycle guard map**

```php
private const ALLOWED = [
    'new' => ['triaged'],
    'triaged' => ['approval_l1','in_progress'],
    'approval_l1' => ['approval_l2','rejected'],
    'approval_l2' => ['in_progress','rejected'],
    'in_progress' => ['waiting_user','waiting_vendor','resolved'],
    'waiting_user' => ['in_progress'],
    'waiting_vendor' => ['in_progress'],
    'resolved' => ['closed'],
    'closed' => ['reopened'],
    'reopened' => ['triaged'],
    'rejected' => ['triaged'],
];
```

```php
private const TRANSITION_RULES = [
    'new->triaged' => ['actor' => 'admin', 'requires' => []],
    'waiting_user->in_progress' => ['actor' => 'admin|assigned_technician|requester', 'requires' => ['requester_response']],
    'in_progress->waiting_user' => ['actor' => 'admin|assigned_technician', 'requires' => ['reason']],
];
```

- [ ] **Step 3: Implement create + transition actions with activity log**

```php
TicketActivity::create([
    'ticket_id' => $ticket->id,
    'actor_id' => auth()->id(),
    'activity_type' => 'status_changed',
    'payload_json' => ['from' => $from, 'to' => $to],
]);
```

```php
AuditLog::create([
    'organization_id' => $ticket->organization_id,
    'actor_id' => auth()->id(),
    'entity_type' => 'ticket',
    'entity_id' => $ticket->id,
    'action' => 'status_changed',
    'before_json' => ['status' => $from],
    'after_json' => ['status' => $to],
    'ip_address' => request()->ip(),
]);
```

```php
if ($assignee->is_active === false) {
    throw DomainException::fromCode('TRANSITION_MISSING_PRECONDITION');
}
```

- [ ] **Step 4: Run ticket tests**

Run:
```bash
php artisan test tests/Feature/Tickets tests/Unit/Tickets -v
```
Expected: PASS.

- [ ] **Step 5: Commit ticket core**

```bash
git add database/migrations app/Domain/Tickets tests/Feature/Tickets tests/Unit/Tickets
git commit -m "feat: implement ticket schema lifecycle transitions and activity log"
```

### Chunk 2 Verification Gate

- [ ] **Step 1: Run chunk-2 acceptance gate**

Run:
```bash
php artisan test tests/Feature/Auth tests/Feature/Tickets tests/Unit/Tickets -v
php artisan test tests/Feature/Auth/UserProvisioningAuthorizationTest.php -v
php artisan test tests/Feature/Tickets/TicketLifecycleTransitionTest.php --filter TRANSITION_ -v
```
Expected: PASS, including CRUD flow, transition guards, and authorization enforcement.

