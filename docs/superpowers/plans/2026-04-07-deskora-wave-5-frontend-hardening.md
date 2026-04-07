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

## Chunk 5: Frontend, QA Gates, and Release Readiness

Skills for this chunk: `@ui-ux-pro-max`, `@test-driven-development`, `@verification-before-completion`, `@requesting-code-review`.

### Task 10: Build Inertia React Frontend Modules

**Files:**
- Create: `resources/js/modules/tickets/pages/{TicketListPage.tsx,TicketDetailPage.tsx,TicketCreatePage.tsx,TicketEditPage.tsx}`
- Create: `resources/js/modules/tickets/components/{TicketTimeline.tsx,TicketTable.tsx}`
- Create: `resources/js/modules/tickets/api/ticketsApi.ts`
- Create: `resources/js/modules/approvals/pages/{PendingApprovalsPage.tsx,ApprovalDecisionPage.tsx}`
- Create: `resources/js/modules/approvals/api/approvalsApi.ts`
- Create: `resources/js/modules/sla/pages/{SlaDashboardPage.tsx,SlaBreachListPage.tsx}`
- Create: `resources/js/modules/sla/components/{SlaBreachWidget.tsx,SlaKpiCards.tsx}`
- Create: `resources/js/modules/sla/api/slaApi.ts`
- Create: `resources/js/modules/assets/pages/{AssetListPage.tsx,AssetDetailPage.tsx,AssetAssignmentPage.tsx}`
- Create: `resources/js/modules/assets/api/assetsApi.ts`
- Create: `resources/js/modules/reporting/pages/{ExportRequestPage.tsx,ExportHistoryPage.tsx,ExportDownloadPage.tsx}`
- Create: `resources/js/modules/reporting/api/reportingApi.ts`
- Create: `resources/js/modules/shared/{components,types,hooks}/`
- Create: `resources/js/modules/shared/bootstrap/{authSession.ts,roleNavigation.ts,lookupApi.ts}`
- Modify: `resources/js/app.tsx`, `routes/web.php`, `vite.config.ts`
- Test: `tests/Feature/Frontend/PageAccessSmokeTest.php`

Sequence constraint:
- Execute this chunk only after Chunk 1-4 backend contracts are merged so frontend work does not overlap unfinished wave gates.

- [ ] **Step 1: Write failing page-access smoke tests**

Run:
```bash
php artisan test tests/Feature/Frontend/PageAccessSmokeTest.php -v
```
Expected: FAIL.

- [ ] **Step 2: Generate UI design system guidance before implementation**

Run:
```bash
python3 .codex/skills/ui-ux-pro-max/scripts/search.py "it helpdesk operations dashboard professional modular" --design-system -p "Deskora"
```
Expected: design recommendations produced and used as implementation input.

- [ ] **Step 3: Implement tickets module pages/adapters**

```tsx
export function TicketListPage() {
  const { data } = useTicketsQuery();
  return <TicketTable rows={data.items} />;
}
```

- [ ] **Step 4: Implement approvals and SLA modules**

```tsx
export function PendingApprovalsPage() {
  const { data } = usePendingApprovalsQuery();
  return <ApprovalList rows={data.items} />;
}
```

- [ ] **Step 5: Implement assets and reporting modules**

```tsx
export function ExportHistoryPage() {
  const { data } = useExportHistoryQuery();
  return <ExportTable rows={data.items} />;
}
```

- [ ] **Step 6: Implement shared bootstrap contracts**

```ts
export const loadAuthSession = async () => fetch('/api/session').then(r => r.json());
export const loadLookups = async () => fetch('/api/lookups').then(r => r.json());
```

- [ ] **Step 7: Re-run smoke tests + build**

Run:
```bash
php artisan test tests/Feature/Frontend/PageAccessSmokeTest.php -v
npm run build
```
Expected: tests PASS and frontend build succeeds.

- [ ] **Step 8: Commit frontend modules**

```bash
git add resources/js routes/web.php tests/Feature/Frontend vite.config.ts
git commit -m "feat: implement inertia react modules for tickets approvals sla assets reporting"
```

### Task 11: Full Verification Gate and Local Runbook

**Files:**
- Create: `docs/runbooks/local-setup.md`
- Create: `docs/runbooks/qa-checklist.md`
- Modify: `README.md`
- Test: `tests/Feature/Regression/RoleJourneyRegressionTest.php`

- [ ] **Step 1: Write failing end-to-end role journey regression test**

Run:
```bash
php artisan test tests/Feature/Regression/RoleJourneyRegressionTest.php -v
```
Expected: FAIL initially.

- [ ] **Step 2: Implement any missing integration glue from failing assertions**

```php
// Example integration assertion target:
// admin can create user, user can create ticket, approver can approve, technician can resolve, requester can close.
```

- [ ] **Step 3: Run full verification**

Run:
```bash
php artisan test
npm run build
php artisan queue:work --once
php artisan test tests/Feature/Auth/UserProvisioningAuthorizationTest.php tests/Feature/Tickets tests/Feature/Approvals tests/Feature/SLA -v
php artisan test tests/Feature/Reporting/ExportLifecycleTest.php tests/Feature/Reporting/ExportAuthorizationTest.php -v
php artisan test tests/Unit/Reporting/ExportRetentionContractTest.php -v
php artisan test --coverage --min=80 tests/Feature/Approvals tests/Feature/SLA tests/Unit/SLA
```
Expected: all checks pass.

- [ ] **Step 4: Write local runbook and QA checklist**

```markdown
# Local Setup
1. cp .env.example .env
2. composer install
3. npm install
4. php artisan key:generate
5. php artisan migrate --seed
6. npm run dev
7. php artisan serve
```

- [ ] **Step 5: Commit hardening and docs**

```bash
git add README.md docs/runbooks tests/Feature/Regression
git commit -m "docs: add local runbook qa checklist and regression verification gate"
```
