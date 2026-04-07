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

## Chunk 3: Approval Engine and SLA Engine

Skills for this chunk: `@test-driven-development`, `@systematic-debugging`, `@verification-before-completion`.

### Task 6: Implement Approval Policies and Two-Level Approval Flow

**Files:**
- Create: `database/migrations/*_create_approval_tables.php`
- Create: `app/Domain/Approvals/Models/{ApprovalPolicy.php,ApprovalRequest.php,ApprovalDecision.php}`
- Create: `app/Domain/Approvals/Actions/{CreateApprovalPolicy.php,UpdateApprovalPolicy.php,DeactivateApprovalPolicy.php,StartApprovalFlow.php,ApproveLevel1.php,ApproveLevel2.php,RejectApproval.php,ResubmitForApproval.php}`
- Create: `app/Domain/Approvals/Queries/{GetApprovalPolicy.php,ListApprovalPolicies.php,GetApprovalState.php,ListPendingApprovals.php}`
- Create: `app/Application/Workflows/TicketApprovalWorkflow.php`
- Test: `tests/Feature/Approvals/TwoLevelApprovalFlowTest.php`
- Test: `tests/Feature/Approvals/ApprovalConcurrencyTest.php`
- Test: `tests/Feature/Approvals/ApprovalFallbackAndUnavailableTest.php`

- [ ] **Step 1: Write failing approval tests**

Run:
```bash
php artisan test tests/Feature/Approvals/TwoLevelApprovalFlowTest.php tests/Feature/Approvals/ApprovalConcurrencyTest.php tests/Feature/Approvals/ApprovalFallbackAndUnavailableTest.php -v
```
Expected: FAIL.

- [ ] **Step 2: Implement approval schema + policy CRUD**

```php
Schema::create('approval_policies', function (Blueprint $table) {
    $table->id();
    $table->foreignId('organization_id');
    $table->string('ticket_type');
    $table->string('priority');
    $table->boolean('requires_approval')->default(true);
    $table->foreignId('l1_approver_user_id');
    $table->foreignId('l2_approver_user_id');
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});

DB::statement("CREATE UNIQUE INDEX approval_request_active_unique ON approval_requests(ticket_id) WHERE state IN ('pending_l1','pending_l2')");
DB::statement("CREATE UNIQUE INDEX approval_policy_active_unique ON approval_policies(organization_id, ticket_type, priority) WHERE is_active = true");
```

- [ ] **Step 3: Implement L1/L2 actions with stale-version check**

```php
if ($request->version !== $expectedVersion) {
    throw DomainException::fromCode('STALE_VERSION');
}
```

```php
if (!$fallbackApprover) {
    throw DomainException::fromCode('APPROVER_UNAVAILABLE');
}
```

```php
if ($l1ApproverId === $l2ApproverId) {
    $l2ApproverId = $fallbackApprover->id;
}
```

- [ ] **Step 4: Re-run approval tests**

Run:
```bash
php artisan test tests/Feature/Approvals -v
```
Expected: PASS.

- [ ] **Step 5: Commit approval flow**

```bash
git add database/migrations app/Domain/Approvals app/Application/Workflows tests/Feature/Approvals
git commit -m "feat: implement approval policies and two-level approval workflow"
```

### Task 7: Implement SLA Policies, Timelines, and Breach Tracking

**Files:**
- Create: `database/migrations/*_create_sla_tables.php`
- Create: `app/Domain/SLA/Models/{SlaPolicy.php,SlaTimeline.php}`
- Create: `app/Domain/SLA/Actions/{CreateSlaPolicy.php,UpdateSlaPolicy.php,DeactivateSlaPolicy.php,StartSla.php,PauseSla.php,ResumeSla.php,CompleteSla.php,MarkSlaBreach.php}`
- Create: `app/Domain/SLA/Services/SlaCalculator.php`
- Create: `app/Domain/SLA/Queries/{GetSlaPolicy.php,ListSlaPolicies.php,GetSlaState.php,ListSlaBreaches.php,GetSlaDashboardMetrics.php}`
- Test: `tests/Feature/SLA/SlaPauseResumeTest.php`
- Test: `tests/Feature/SLA/SlaReopenBehaviorTest.php`
- Test: `tests/Unit/SLA/SlaCalculatorTest.php`

- [ ] **Step 1: Write failing SLA tests**

Run:
```bash
php artisan test tests/Feature/SLA tests/Unit/SLA -v
```
Expected: FAIL.

- [ ] **Step 2: Implement SLA schema and policy constraints**

```php
DB::statement("CREATE UNIQUE INDEX sla_policy_active_unique ON sla_policies(organization_id, ticket_type, priority) WHERE is_active = true");
DB::statement("CREATE UNIQUE INDEX sla_timeline_active_unique ON sla_timelines(ticket_id) WHERE state IN ('active','paused')");
```

- [ ] **Step 3: Implement calculator and transition hooks**

```php
public function pause(SlaTimeline $timeline, Carbon $at): void
{
    $timeline->state = 'paused';
    $timeline->paused_total_seconds += max(0, $timeline->last_resumed_at->diffInSeconds($at));
    $timeline->save();
}
```

- [ ] **Step 4: Run SLA tests**

Run:
```bash
php artisan test tests/Feature/SLA tests/Unit/SLA -v
```
Expected: PASS.

- [ ] **Step 5: Commit SLA engine**

```bash
git add database/migrations app/Domain/SLA tests/Feature/SLA tests/Unit/SLA
git commit -m "feat: implement sla policy timeline pause resume and breach tracking"
```

### Chunk 3 Verification Gate

- [ ] **Step 1: Run chunk-3 acceptance and coverage gate**

Run:
```bash
php artisan test tests/Feature/Approvals tests/Feature/SLA tests/Unit/SLA -v
php artisan test tests/Feature/Approvals/ApprovalFallbackAndUnavailableTest.php -v
php artisan test tests/Feature/Auth/UserProvisioningAuthorizationTest.php -v
php artisan test --coverage --min=80 tests/Feature/Approvals tests/Feature/SLA tests/Unit/SLA
```
Expected: PASS for approval happy/stale/reject/resubmit/fallback flows and SLA pause/reopen/breach semantics with >=80% coverage in SLA+Approvals.

