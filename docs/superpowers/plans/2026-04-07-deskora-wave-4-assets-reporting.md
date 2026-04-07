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

## Chunk 4: Assets and Reporting Exports

Skills for this chunk: `@test-driven-development`, `@find-docs`, `@verification-before-completion`.

### Task 8: Implement Asset Inventory and Assignment Constraints

**Files:**
- Create: `database/migrations/*_create_assets_tables.php`
- Create: `app/Domain/Assets/Models/{Asset.php,AssetAssignment.php}`
- Create: `app/Domain/Assets/Actions/{CreateAsset.php,AssignAsset.php,UnassignAsset.php,LinkAssetToTicket.php,UnlinkAssetFromTicket.php,ChangeAssetStatus.php}`
- Create: `app/Domain/Assets/Queries/{GetAssetDetail.php,ListAssets.php,GetAssetHistory.php}`
- Test: `tests/Feature/Assets/AssetAssignmentInvariantTest.php`
- Test: `tests/Feature/Assets/AssetTicketLinkTest.php`
- Test: `tests/Feature/Assets/AssetCrudAndQueryTest.php`

- [ ] **Step 1: Write failing asset tests**

Run:
```bash
php artisan test tests/Feature/Assets -v
```
Expected: FAIL.

- [ ] **Step 2: Implement asset schema with XOR check constraint**

```php
DB::statement("
ALTER TABLE asset_assignments
ADD CONSTRAINT asset_assignment_target_xor
CHECK (
  ((assigned_to_user_id IS NOT NULL)::int + (assigned_to_ticket_id IS NOT NULL)::int) = 1
)
");
DB::statement("CREATE UNIQUE INDEX asset_assignment_active_unique ON asset_assignments(asset_id) WHERE released_at IS NULL");
```

- [ ] **Step 3: Implement assign/link/unlink actions**

```php
public function __invoke(int $assetId, int $ticketId): AssetAssignment
{
    return AssetAssignment::create([
        'asset_id' => $assetId,
        'assigned_to_ticket_id' => $ticketId,
        'assigned_at' => now(),
    ]);
}
```

- [ ] **Step 4: Run asset tests**

Run:
```bash
php artisan test tests/Feature/Assets -v
```
Expected: PASS.

- [ ] **Step 5: Commit assets module**

```bash
git add database/migrations app/Domain/Assets tests/Feature/Assets
git commit -m "feat: implement assets inventory assignments and ticket linkage"
```

### Task 9: Implement Async Reporting Exports (Excel/PDF)

**Files:**
- Create: `database/migrations/*_create_export_jobs_table.php`
- Create: `app/Domain/Reporting/Models/ExportJob.php`
- Create: `app/Domain/Reporting/Actions/{RequestExport.php,RunExport.php,FailExport.php,ExpireExportFile.php}`
- Create: `app/Domain/Reporting/Queries/{NormalizeExportFilters.php,BuildExportDatasetQuery.php}`
- Create: `app/Infrastructure/Queue/Jobs/{RunExportJob.php,CleanupExpiredExportsJob.php}`
- Create: `app/Infrastructure/Exports/{TicketsSummaryExcel.php,TicketsSlaExcel.php,AssetsInventoryExcel.php,PdfReportRenderer.php}`
- Create: `app/Http/Controllers/Reporting/ExportController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Reporting/ExportLifecycleTest.php`
- Test: `tests/Feature/Reporting/ExportAuthorizationTest.php`
- Test: `tests/Unit/Reporting/ExportFilterContractTest.php`
- Test: `tests/Unit/Reporting/ExportRetentionContractTest.php`

- [ ] **Step 1: Write failing export tests**

Run:
```bash
php artisan test tests/Feature/Reporting -v
```
Expected: FAIL.

- [ ] **Step 2: Implement export request action and idempotency behavior**

```php
$existing = ExportJob::query()
    ->where('requested_by', auth()->id())
    ->whereIn('status', ['queued','processing'])
    ->where('fingerprint', $fingerprint)
    ->where('created_at', '>=', now()->subSeconds(60))
    ->first();

if ($existing) {
    return response()->json(['existing_job_id' => $existing->id], 202);
}
```

```php
// Queue unavailable contract:
if ($queueUnavailable) {
    throw DomainException::fromCode('QUEUE_UNAVAILABLE'); // HTTP 503
}
```

- [ ] **Step 3: Implement queued runners + cleanup job**

```php
class RunExportJob implements ShouldQueue
{
    public int $tries = 3;
    public function backoff(): array { return [5, 15, 45]; }
    public function tags(): array { return ['correlation:'.request()->header('X-Correlation-Id')]; }
}
```

- [ ] **Step 4: Run reporting tests**

Run:
```bash
php artisan test tests/Feature/Reporting tests/Unit/Reporting -v
```
Expected: PASS.

- [ ] **Step 5: Commit reporting/export module**

```bash
git add database/migrations app/Domain/Reporting app/Infrastructure/Queue app/Infrastructure/Exports app/Http/Controllers/Reporting tests/Feature/Reporting
git commit -m "feat: implement async excel pdf exports with idempotency and cleanup"
```

### Chunk 4 Verification Gate

- [ ] **Step 1: Run chunk-4 acceptance gate**

Run:
```bash
php artisan test tests/Feature/Assets tests/Feature/Reporting tests/Unit/Reporting -v
php artisan test tests/Feature/Reporting/ExportAuthorizationTest.php -v
php artisan test tests/Unit/Reporting/ExportRetentionContractTest.php -v
```
Expected: PASS with invariant checks (XOR + active assignment unique), filter contract validation (`422 VALIDATION_FAILED` for unknown keys), queue unavailable behavior (`503` and no row creation), signed download path verification, 7-day retention semantics, and export/asset audit trail assertions.

