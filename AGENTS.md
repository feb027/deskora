# AGENTS.md

## Project
- Name: `Deskora`
- Type: `IT Helpdesk + Asset Management + SLA Dashboard` (MVP)
- Stack: `Laravel 12 + Inertia React TypeScript + PostgreSQL + Redis`

## MVP Scope
- Ticketing lifecycle
- Two-level approval workflow
- SLA timer + dashboard
- Asset/inventory + assignment history
- RBAC (`admin`, `technician`, `user`)
- PDF/Excel export via async jobs

## Planning Artifacts
- Spec: `docs/superpowers/specs/2026-04-07-deskora-design.md`
- Plan index: `docs/superpowers/plans/2026-04-07-deskora-mvp-implementation.md`
- Wave plans:
  - `docs/superpowers/plans/2026-04-07-deskora-wave-1-foundation.md`
  - `docs/superpowers/plans/2026-04-07-deskora-wave-2-users-ticket-core.md`
  - `docs/superpowers/plans/2026-04-07-deskora-wave-3-approval-sla.md`
  - `docs/superpowers/plans/2026-04-07-deskora-wave-4-assets-reporting.md`
  - `docs/superpowers/plans/2026-04-07-deskora-wave-5-frontend-hardening.md`

## Execution Rules
- Execute wave-by-wave in order: `Wave 1 -> Wave 2 -> Wave 3 -> Wave 4 -> Wave 5`.
- Do not start next wave before current wave verification gate is PASS.
- Do not implement outside approved spec/plan scope.
- Prefer smallest safe change; keep file ownership clear and domain-bounded.

## Skill Policy
- Always use `find-docs` for external frameworks/libraries.
- Use `test-driven-development` before feature/bugfix implementation.
- Use `systematic-debugging` for failures/regressions.
- Use `verification-before-completion` before any completion claim.
- Use `requesting-code-review` after major wave completion.
- For frontend/UI tasks, use `ui-ux-pro-max` before implementation decisions.

## Subagent Policy
- Use subagents for independent tasks with non-overlapping write paths.
- Keep blocking critical-path work local when immediate result is needed.
- Require explicit file ownership per subagent task.
- Integrate only after verification checks pass.

## Code Quality
- Follow modular boundaries:
  - `app/Domain/*`
  - `app/Application/*`
  - `app/Infrastructure/*`
  - `resources/js/modules/*`
- No silent catches/fallbacks for critical domain actions.
- Keep domain invariants explicit and test-backed.

## Git Hygiene
- 1 minor task = 1 commit.
- Major task split commits: `schema`, `logic`, `tests`, `docs`.
- Use Conventional Commits (`feat:`, `fix:`, `test:`, `docs:`, `refactor:`, `chore:`).
- Avoid mixed commits across unrelated domains.

## Verification Baseline
- Run wave-specific tests from plan gate.
- Run authorization tests for role boundaries.
- Enforce coverage gate where defined (`SLA` + `Approvals` >= 80%).

