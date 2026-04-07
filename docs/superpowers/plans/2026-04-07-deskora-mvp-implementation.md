# Deskora MVP Implementation Plan Index

> **For agentic workers:** REQUIRED: Use superpowers:subagent-driven-development (if subagents available) or superpowers:executing-plans to implement this plan set. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build Deskora MVP end-to-end with ticketing, 2-level approvals, SLA engine/dashboard, asset management, RBAC, and async PDF/Excel exports.

**Architecture:** Modular Laravel monolith with domain-first boundaries in `app/Domain/*`, orchestration in `app/Application/*`, infrastructure in `app/Infrastructure/*`, and matching frontend modules in `resources/js/modules/*`.

**Tech Stack:** Laravel 12, PHP 8.3, Inertia + React + TypeScript, PostgreSQL, Redis, Pest, spatie/laravel-permission, maatwebsite/excel, barryvdh/laravel-dompdf

---

This master file is the entrypoint/index. The implementation plan is split into 5 wave files:

1. `docs/superpowers/plans/2026-04-07-deskora-wave-1-foundation.md`
2. `docs/superpowers/plans/2026-04-07-deskora-wave-2-users-ticket-core.md`
3. `docs/superpowers/plans/2026-04-07-deskora-wave-3-approval-sla.md`
4. `docs/superpowers/plans/2026-04-07-deskora-wave-4-assets-reporting.md`
5. `docs/superpowers/plans/2026-04-07-deskora-wave-5-frontend-hardening.md`

## Execution Order

- Execute Wave 1 -> Wave 2 -> Wave 3 -> Wave 4 -> Wave 5.
- Do not start next wave before current wave verification gate is PASS.
- Keep commit hygiene: minor task = one commit; major task split into `schema`, `logic`, `tests`, `docs` commits.

## Notes

- This split preserves original task decomposition from the prior monolithic plan file.
- Wave files remain the source of truth for actionable steps.
