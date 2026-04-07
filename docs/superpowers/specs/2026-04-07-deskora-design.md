# Deskora MVP Design Specification

## Document Metadata
- Project Name: Deskora
- Date: 2026-04-07
- Stage: Design Approved (Revised after spec review)
- Target: MVP (local-first), portfolio-ready

## 1. Product Goal
Deskora is an integrated IT operations application that unifies helpdesk ticketing, two-level approvals, asset management, SLA tracking, and PDF/Excel reporting in one maintainable system.

MVP objective: deliver a complete and demonstrable v1 with realistic operational workflows and clean architecture for long-term extension.

## 2. Scope
### 2.1 In Scope (MVP)
- Ticketing lifecycle management
- Two-level approval workflow for policy-mandated tickets
- Asset inventory and assignment history
- SLA timer engine and SLA dashboard
- RBAC with roles: `admin`, `technician`, `user`
- Export to PDF and Excel using async jobs
- Local-first runtime (Docker/dev machine), VPS-ready architecture

### 2.2 Out of Scope (MVP)
- Public self-registration
- Multi-tenant runtime behavior (single tenant only)
- SSO (Google/OIDC/SAML)
- Mobile app
- Procurement or finance module

## 3. Fixed Decisions
- Authentication: email + password
- User provisioning: admin-only
- Tenancy: single-tenant runtime, tenant-ready schema (`organization_id`)
- Approval depth: exactly L1 then L2
- SLA policy key: `ticket_type + priority`
- Deployment target for now: local-first

## 4. Technology Stack
- Backend: Laravel 12, PHP 8.3
- Frontend: Inertia + React + TypeScript
- Database: PostgreSQL
- Queue/Cache: Redis
- RBAC: spatie/laravel-permission
- Excel export: maatwebsite/excel
- PDF export: barryvdh/laravel-dompdf (fixed choice)
- Testing: Pest (feature + unit)

## 5. Architecture
### 5.1 Style
Modular monolith with strict domain boundaries.

### 5.2 Backend module boundaries and contracts
| Module | Owns Data | Public Commands (write) | Public Queries (read) | Domain Events |
| --- | --- | --- | --- | --- |
| Tickets | tickets, ticket_activities | `CreateTicket`, `TriagedTicket`, `AssignTicket`, `TransitionTicketStatus`, `ResolveTicket`, `CloseTicket`, `ReopenTicket` | `GetTicketDetail`, `ListTickets` | `TicketCreated`, `TicketStatusChanged`, `TicketAssigned`, `TicketResolved`, `TicketClosed`, `TicketReopened` |
| Approvals | approval_policies, approval_requests, approval_decisions | `CreateApprovalPolicy`, `UpdateApprovalPolicy`, `DeactivateApprovalPolicy`, `StartApprovalFlow`, `ApproveLevel1`, `ApproveLevel2`, `RejectApproval`, `ResubmitForApproval` | `GetApprovalPolicy`, `ListApprovalPolicies`, `GetApprovalState`, `ListPendingApprovals` | `ApprovalPolicyCreated`, `ApprovalPolicyUpdated`, `ApprovalPolicyDeactivated`, `ApprovalRequested`, `ApprovalGrantedL1`, `ApprovalGrantedL2`, `ApprovalRejected` |
| SLA | sla_policies, sla_timelines | `CreateSlaPolicy`, `UpdateSlaPolicy`, `DeactivateSlaPolicy`, `StartSla`, `PauseSla`, `ResumeSla`, `CompleteSla`, `MarkSlaBreach` | `GetSlaPolicy`, `ListSlaPolicies`, `GetSlaState`, `ListSlaBreaches`, `GetSlaDashboardMetrics` | `SlaPolicyCreated`, `SlaPolicyUpdated`, `SlaPolicyDeactivated`, `SlaStarted`, `SlaPaused`, `SlaResumed`, `SlaBreached`, `SlaCompleted` |
| Assets | assets, asset_assignments | `CreateAsset`, `AssignAsset`, `UnassignAsset`, `ChangeAssetStatus`, `LinkAssetToTicket`, `UnlinkAssetFromTicket` | `GetAssetDetail`, `ListAssets`, `GetAssetHistory` | `AssetCreated`, `AssetAssigned`, `AssetUnassigned`, `AssetStatusChanged`, `AssetLinkedToTicket`, `AssetUnlinkedFromTicket` |
| Users | users, roles, permissions | `CreateUserByAdmin`, `AssignRole`, `DeactivateUser`, `ResetUserPassword` | `GetUserDetail`, `ListUsers` | `UserCreatedByAdmin`, `RoleAssigned`, `UserDeactivated` |
| Reporting | export_jobs | `RequestExport`, `RunExport`, `FailExport`, `ExpireExportFile` | `GetExportJobStatus`, `ListExportHistory` | `ExportRequested`, `ExportCompleted`, `ExportFailed`, `ExportExpired` |

### 5.3 Cross-module dependency rules
- Tickets may call Approvals and SLA through Application layer orchestration only.
- Assets cannot directly mutate ticket status; it can only link/unlink assets to ticket.
- Reporting reads from domain query interfaces only; it does not bypass domain invariants.
- Direct DB access across domains is forbidden except read-only reporting projections.

### 5.4 Frontend module boundaries
- `resources/js/modules/tickets`
- `resources/js/modules/approvals`
- `resources/js/modules/sla`
- `resources/js/modules/assets`
- `resources/js/modules/reporting`
- `resources/js/modules/shared`

Each module owns its own pages, local components, hooks, and API adapters. Shared utilities live only in `shared`.

Route ownership:
- `/tickets/*` -> tickets module
- `/approvals/*` -> approvals module
- `/sla/*` -> sla module
- `/assets/*` -> assets module
- `/reports/*` -> reporting module

Frontend API boundaries:
- Modules may call only their domain API endpoints plus read-only shared lookup endpoints.
- Cross-module UI composition is allowed through shared presentational components, not shared domain state stores.

Page and adapter ownership:
- tickets module owns: ticket list, ticket detail, ticket create/edit, ticket timeline components, `ticketsApi.ts`.
- approvals module owns: pending approvals page, approval decision forms, `approvalsApi.ts`.
- sla module owns: SLA dashboard pages, breach widgets, `slaApi.ts`.
- assets module owns: asset list/detail/assignment pages, `assetsApi.ts`.
- reporting module owns: export request/history/download pages, `reportingApi.ts`.
- shared module owns: auth session bootstrap, role-aware navigation, lookup APIs (`priorities`, `ticket_types`, `statuses`).

### 5.5 Command/query interface contracts
All domain commands and queries must follow this contract shape:
- Input DTO: validated and typed.
- Output DTO: deterministic response payload.
- Error shape: `{ code, message, details? }` with explicit HTTP mapping.

Standard error code set:
- `UNAUTHENTICATED` -> 401
- `UNAUTHORIZED` -> 403
- `INVALID_TRANSITION` -> 422
- `VALIDATION_FAILED` -> 422
- `STALE_VERSION` -> 409
- `POLICY_NOT_FOUND` -> 422
- `APPROVER_UNAVAILABLE` -> 422
- `QUEUE_UNAVAILABLE` -> 503
- `RESOURCE_NOT_FOUND` -> 404
- `INTERNAL_ERROR` -> 500

Concurrency and idempotency contract:
- Approvals: optimistic lock via `version`; stale write returns `STALE_VERSION`.
- Ticket transitions: require expected current status check; mismatch returns `INVALID_TRANSITION`.
- Export request: idempotency key per requester + normalized filter hash within 60 seconds to prevent duplicate jobs.
- Duplicate export behavior: return existing queued/processing job (`202` with `existing_job_id`) instead of creating a new job.

## 6. Data Model
### 6.1 Core tables and required fields
- `organizations`: `id`, `name`, `timezone`, `is_active`
- `users`: `id`, `organization_id`, `name`, `email`, `password`, `is_active` with unique constraint `(organization_id, email)`
- `tickets`: `id`, `organization_id`, `requester_id`, `assignee_id (nullable)`, `ticket_type`, `priority`, `status`, `title`, `description`, `opened_at`, `resolved_at (nullable)`, `closed_at (nullable)`, `reopen_count`
- `ticket_activities`: `id`, `ticket_id`, `actor_id`, `activity_type`, `payload_json`, `created_at`
- `approval_policies`: `id`, `organization_id`, `ticket_type`, `priority`, `requires_approval`, `l1_approver_user_id`, `l2_approver_user_id`, `is_active`
- `approval_requests`: `id`, `ticket_id (unique active)`, `level`, `approver_id`, `state`, `due_at`, `version`
- `approval_decisions`: `id`, `approval_request_id`, `ticket_id`, `level`, `decision`, `decider_id`, `reason`, `decided_at`
- `sla_policies`: `id`, `organization_id`, `ticket_type`, `priority`, `first_response_minutes`, `resolution_minutes`, `is_active`
- `sla_timelines`: `id`, `ticket_id (unique active)`, `first_response_due_at`, `resolution_due_at`, `paused_total_seconds`, `state`, `breached_first_response_at (nullable)`, `breached_resolution_at (nullable)`
- `assets`: `id`, `organization_id`, `asset_tag`, `name`, `category`, `status`, `serial_number (nullable)`, `purchase_date (nullable)`, `warranty_until (nullable)` with unique constraint `(organization_id, asset_tag)`
- `asset_assignments`: `id`, `asset_id`, `assigned_to_user_id (nullable)`, `assigned_to_ticket_id (nullable)`, `assigned_at`, `released_at (nullable)`
- `export_jobs`: `id`, `organization_id`, `requested_by`, `export_type`, `filters_json`, `status`, `file_path (nullable)`, `error_message (nullable)`, `attempt_count`, `expires_at (nullable)`
- `audit_logs`: `id`, `organization_id`, `actor_id`, `entity_type`, `entity_id`, `action`, `before_json`, `after_json`, `ip_address`, `created_at`

### 6.2 Relationship constraints
- One ticket has many activities.
- One active approval flow per ticket at a time.
- One active SLA timeline per ticket at a time.
- One asset can have many assignment history records, but max one active assignment.
- Export job belongs to one requester and one organization.

### 6.3 Invariants
- Closed ticket cannot return to In Progress directly; must go through Reopened.
- L2 approval is impossible before L1 approved.
- Ticket status changes always produce one activity record and one audit log.
- Deactivated user cannot be assigned to new ticket or approval.
- For active `asset_assignments`, exactly one target is set: `assigned_to_user_id XOR assigned_to_ticket_id`.

### 6.4 DB-level constraint strategy
- `approval_requests`: partial unique index on `(ticket_id)` where `state in ('pending_l1','pending_l2')`.
- `asset_assignments`: partial unique index on `(asset_id)` where `released_at is null`.
- `asset_assignments`: check constraint for target exclusivity: exactly one of `assigned_to_user_id` or `assigned_to_ticket_id` must be non-null.
- `sla_timelines`: partial unique index on `(ticket_id)` where `state in ('active','paused')`.
- `approval_policies`: unique index on `(organization_id, ticket_type, priority)` where `is_active=true`.

### 6.5 Canonical enums
- Ticket status: `new`, `triaged`, `approval_l1`, `approval_l2`, `in_progress`, `waiting_user`, `waiting_vendor`, `resolved`, `closed`, `rejected`, `reopened`.
- Approval request state: `pending_l1`, `pending_l2`, `approved`, `rejected`, `cancelled`.
- SLA timeline state: `active`, `paused`, `completed`, `breached`.
- Asset status: `in_stock`, `in_use`, `maintenance`, `retired`.
- Export job status: `queued`, `processing`, `completed`, `failed`, `expired`.

## 7. Workflow Specification
### 7.1 Ticket status transition matrix
| From | To | Allowed Actor | Preconditions | Side Effects | On Invalid |
| --- | --- | --- | --- | --- | --- |
| New | Triaged | Admin | ticket exists, requester active | create activity, evaluate approval and SLA policy, start SLA timeline | 422 validation error + audit |
| Triaged | Approval L1 | System | approval required by policy | create approval request L1 | 422 + audit |
| Triaged | In Progress | Admin, Assigned Technician | approval not required | assign technician optional | 422 + audit |
| Approval L1 | Approval L2 | L1 Approver | decision=approved | write decision L1, create L2 request | 409 stale version / 403 unauthorized |
| Approval L1 | Rejected | L1 Approver | decision=rejected with reason | mark ticket rejected, pause SLA | 409/403 |
| Approval L2 | In Progress | L2 Approver | decision=approved | write decision L2, resume SLA | 409/403 |
| Approval L2 | Rejected | L2 Approver | decision=rejected with reason | mark ticket rejected, pause SLA | 409/403 |
| In Progress | Waiting User | Admin, Assigned Technician | reason required | pause SLA, create activity + event | 422 + audit |
| In Progress | Waiting Vendor | Admin, Assigned Technician | reason required | pause SLA | 422 + audit |
| Waiting User | In Progress | Admin, Assigned Technician, Requester | requester response exists | resume SLA | 422 + audit |
| Waiting Vendor | In Progress | Admin, Assigned Technician | vendor update exists | resume SLA | 422 + audit |
| In Progress | Resolved | Admin, Assigned Technician | resolution summary required | set resolved_at, complete resolution SLA timer | 422 + audit |
| Resolved | Closed | Admin, Assigned Technician, Requester | close note optional | set closed_at | 422 + audit |
| Closed | Reopened | Requester, Admin | reopen reason required | increment reopen_count, clear closed_at, restart resolution SLA | 422 + audit |
| Reopened | Triaged | System | reopen transaction committed | create activity, resume approval check path | 422 + audit |
| Rejected | Triaged | Requester, Admin | ticket edited with correction note | create new approval flow if needed | 422 + audit |

### 7.2 Approval flow rules
- Approvers are resolved from `approval_policies` for the ticket's `ticket_type + priority`.
- `l1_approver_user_id` and `l2_approver_user_id` must be active users.
- If configured approver is inactive, fallback is the earliest-created active admin user.
- If L1 and L2 resolve to the same user, L2 is reassigned to fallback admin.
- If no active admin exists for fallback, operation returns 422 `APPROVER_UNAVAILABLE` and ticket remains `triaged`.
- Reassignment allowed only by admin while request state is pending.
- Approval concurrency control: optimistic lock using `version`; stale submit returns HTTP 409.
- Rejection requires non-empty reason.
- Resubmission path: requester updates ticket, then `ResubmitForApproval` creates fresh L1 request; previous flow stays immutable.

### 7.3 SLA semantics
- Clock basis: 24/7 (no business-hours calendar in MVP).
- Timezone source: organization timezone; default `Asia/Bangkok`.
- Dual timers:
  - First response timer starts at ticket creation and stops at `New -> Triaged`.
  - Resolution timer starts at `New -> Triaged`.
- Pause states (resolution timer only): `Waiting User`, `Waiting Vendor`.
- Resume states (resolution timer only): `In Progress`, `Approval L1`, `Approval L2`.
- Stop condition (resolution): ticket reaches `Resolved`.
- Reopen behavior: resolution timer restarts from reopen time; first-response timer remains historical.
- Policy requirement: active SLA policy for `ticket_type + priority` must exist before `New -> Triaged`; otherwise return 422 `POLICY_NOT_FOUND`.
- Rejection/resubmission behavior:
  - On `Approval L1/L2 -> Rejected`, resolution timer is paused.
  - On `Rejected -> Triaged`, timer stays paused.
  - Resolution timer resumes only when ticket enters `Approval L1`, `Approval L2`, or `In Progress`.

## 8. RBAC Permission Matrix
| Action | Admin | Technician | User |
| --- | --- | --- | --- |
| Create ticket | ✅ | ✅ | ✅ (own) |
| View ticket | ✅ | ✅ (assigned tickets or assigned as active approver) | ✅ (own only) |
| Transition ticket status | ✅ | ✅ (assigned tickets only) | Limited (`Waiting User -> In Progress`, `Closed -> Reopened`, `Rejected -> Triaged` on own ticket) |
| Approve L1/L2 | ✅ (if assigned approver) | ✅ (if assigned approver) | ❌ |
| Manage SLA policy | ✅ | ❌ | ❌ |
| Manage assets | ✅ | ✅ (status/link operations) | ❌ |
| Create user / assign role | ✅ | ❌ | ❌ |
| Request export | ✅ | ✅ (ticket + SLA reports only, assigned-ticket scope) | ❌ |
| Download export file | ✅ | ✅ (own export jobs) | ❌ |

## 9. Reporting and Export Specification
### 9.1 Export lifecycle
`queued -> processing -> completed | failed`, and only `completed` may transition to `expired`.

Supported `export_type` values:
- `tickets_summary`
- `tickets_sla`
- `assets_inventory`

`filters_json` schema (normalized):
- `date_from` (ISO date)
- `date_to` (ISO date)
- `status[]`
- `ticket_type[]`
- `priority[]`
- `assignee_id` (nullable)
- `asset_status[]` (for assets export)

Per-export-type filter contract:
- `tickets_summary`:
  - allowed: `date_from`, `date_to`, `status[]`, `ticket_type[]`, `priority[]`, `assignee_id`
  - required: `date_from`, `date_to`
- `tickets_sla`:
  - allowed: `date_from`, `date_to`, `status[]`, `ticket_type[]`, `priority[]`, `assignee_id`
  - required: `date_from`, `date_to`
- `assets_inventory`:
  - allowed: `date_from`, `date_to`, `asset_status[]`
  - required: none
- Unknown filter keys return 422 `VALIDATION_FAILED`.

### 9.2 Async and retry behavior
- Queue driver: Redis.
- Retry policy: up to 3 attempts with exponential backoff.
- On permanent failure: set `status=failed`, store sanitized `error_message`, create audit log.

### 9.3 Authorization and file access
- Only requester (including technician requester) and admin may download a generated export file.
- Download URL uses signed route with expiry.

### 9.4 Retention and cleanup
- Export file retention: 7 days.
- Daily cleanup job marks only completed exports as expired and removes their files.
- Failed jobs are retained without file cleanup actions.
- If queue unavailable, API returns 503 and no export_job row is created.

## 10. Error Handling Specification
- Invalid state transitions: HTTP 422 with explicit transition code.
- Stale approval decision (version mismatch): HTTP 409.
- Unauthenticated request: HTTP 401.
- Unauthorized access: HTTP 403 with audit entry.
- Missing SLA policy: block operation + 422 `POLICY_NOT_FOUND` + audit log.
- Missing fallback approver: block operation + 422 `APPROVER_UNAVAILABLE` + audit log.
- Queue unavailable for exports: return 503 `QUEUE_UNAVAILABLE`.
- Canonical transition codes:
  - `TRANSITION_NOT_ALLOWED_ROLE`
  - `TRANSITION_INVALID_STATE`
  - `TRANSITION_MISSING_PRECONDITION`
- Queue/export failures: fail job gracefully, keep traceable status, no silent swallow.
- DB transaction conflicts: retry once for idempotent operations, then fail with 409/500 as appropriate.

## 11. Non-Functional Requirements (Measurable)
- API responsiveness (local MVP target): p95 < 500ms for ticket list and detail endpoints on dataset <= 10k tickets.
- Export kickoff latency: API response < 2s (job queued, not completed).
- Export completion target (10k rows): <= 60s in local benchmark environment.
- Reliability:
  - no silent failures on critical domain actions
  - 100% critical actions generate activity + audit logs
- Test baseline:
  - all feature tests and authorization tests must pass before merge
  - minimum 80% line coverage on `SLA` and `Approvals` domains

## 12. Testing Strategy
### 12.1 Feature tests
- Ticket lifecycle transitions including invalid transition checks
- Approval L1/L2 including rejection and resubmission
- SLA pause/resume, breach generation, and reopen behavior
- Asset assignment/linkage history behavior
- Export request -> completion/failure -> download authorization

### 12.2 Unit tests
- SLA due-time calculator and pause accumulation
- Approval approver resolution and fallback logic
- Status transition guard
- Export filter normalization and query builder

### 12.3 Authorization tests
- Role-action matrix verification on route and action layers
- Cross-scope access denial (user reading others' ticket, technician outside scope)

## 13. Debuggability and Auditability
- Correlation ID in logs per request and propagated to queued export jobs.
- Required audit actions:
  - ticket state changes
  - approval decisions and reassignments
  - SLA policy updates
  - asset assignment/status updates
  - export request/download/expiry
- Domain event stream retained for operational tracing.

## 14. Implementation Waves with Entry/Exit Gates
Planning decomposition rule:
- This specification is implemented as multiple plan documents (one per wave), not one monolithic plan.

### Wave 1: Foundation
- Entry: project bootstrap complete.
- Deliverables: auth, admin-only user creation, RBAC base, module scaffolding.
- Exit gate:
  - login + role checks pass
  - user creation restricted to admin
  - base CI checks green

### Wave 2: Ticketing Core
- Entry: Wave 1 passed.
- Deliverables: ticket CRUD, activity timeline, transition guard.
- Exit gate:
  - transition matrix implemented
  - feature tests for ticket lifecycle green

### Wave 3: Approval Engine
- Entry: Wave 2 passed.
- Deliverables: L1/L2 approval flows, rejection, resubmission, concurrency lock.
- Exit gate:
  - approval tests (happy + stale + reject + resubmit) green
  - immutable decision logging verified

### Wave 4: SLA Engine + Dashboard
- Entry: Wave 3 passed.
- Deliverables: SLA policy matrix, timeline, pause/resume, breaches, dashboard metrics.
- Exit gate:
  - SLA feature/unit tests green
  - breach and reopen semantics verified

### Wave 5: Asset Management
- Entry: Wave 4 passed.
- Deliverables: asset CRUD, assignment history, ticket-asset links.
- Exit gate:
  - active assignment invariant enforced
  - asset-link tests green

### Wave 6: Reporting and Hardening
- Entry: Wave 5 passed.
- Deliverables: async PDF/Excel export, retention cleanup, full regression.
- Exit gate:
  - export lifecycle tests green
  - download authorization and cleanup verified
  - full suite green

## 15. MVP Success Criteria
- All feature pillars delivered end-to-end:
  - ticketing
  - 2-level approvals
  - assets
  - SLA engine/dashboard
  - RBAC
  - PDF/Excel export
- Test suite passes with required coverage for critical domains.
- Modular boundaries are preserved (no cross-domain write leakage).
- Local runbook is reproducible for demo.

## 16. Risks and Mitigations
- Scope pressure:
  - Mitigation: strict wave gates and no wave overlap before exit criteria.
- Approval/SLA complexity:
  - Mitigation: policy-driven design + high-priority domain test coverage.
- Export performance:
  - Mitigation: async queue, retry policy, file retention cleanup.
- Maintainability drift:
  - Mitigation: enforce module contracts and commit hygiene.

## 17. Post-MVP Expansion
- Runtime multi-tenant model
- SSO integration
- Notification channels (email/chat)
- Advanced observability stack
- VPS production profile with Caddy + Cloudflare hardening
