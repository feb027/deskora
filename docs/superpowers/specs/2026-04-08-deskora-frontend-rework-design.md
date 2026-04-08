# Deskora Frontend Rework Design Specification

## Document Metadata
- Project Name: Deskora
- Date: 2026-04-08
- Stage: Design Draft Approved by User
- Scope: Frontend UX/UI rework plan for existing MVP modules

## 1. Goal
Rework the Deskora frontend so the application is clean, readable, easy to navigate, operationally efficient, and consistent across modules while preserving existing backend behavior and route contracts.

The target outcome is a desktop-first product UI that stays usable on mobile, supports both light and dark mode, and gives users a clearer working experience for dashboard, tickets, approvals, SLA, assets, and reporting.

## 2. Current UX Problems
- Global navigation lives in a wrapping top header, which weakens orientation in a multi-module app.
- Pages use similar visual treatment regardless of task type, so hierarchy is weak and important actions do not stand out enough.
- Several pages mix incompatible workflows in one screen, such as listing records and creating new records in the same area.
- Detail pages expose data and actions in a flat layout instead of prioritizing the next operational step.
- The current visual system is effectively dark-only and hardcodes colors in components instead of using reusable semantic theme tokens.
- Mixed copy style and inconsistent information density reduce readability.

## 3. Design Principles
- Prioritize work clarity over visual novelty.
- Use hybrid density: dashboard pages can be information-dense, but working pages must feel calmer and easier to scan.
- Optimize for desktop operations first while keeping mobile navigation and core tasks usable.
- Keep one primary action per section.
- Separate page types by intent: overview, list workspace, and detail workspace.
- Prefer Indonesian UI copy with English technical terms only where they are more natural or clearer.
- Implement light and dark mode through semantic tokens, not per-component one-off colors.

## 4. Product UI Direction
Recommended direction: Hybrid workspace.

This direction combines a dense but controlled command-center dashboard with calmer, more readable module pages. The dashboard should support quick operational scanning, while list and detail pages should reduce cognitive load and help users complete the next task with less friction.

This direction is preferred over a minimal facelift because the current issues are structural, not cosmetic. It is preferred over a fully dense enterprise UI because the product also needs readability for ticket handling, approvals, and asset workflows.

## 5. Information Architecture
### 5.1 Global shell
- Replace top-level wrapping module navigation with a persistent left sidebar on desktop.
- Use a mobile drawer for the same navigation tree.
- Reserve the top bar for page context, not for primary navigation.

### 5.2 Sidebar structure
- Primary modules: `Dashboard`, `Tickets`, `Approvals`, `SLA`, `Assets`, `Reporting`
- Secondary utilities: `Profile`, `Theme`, `Log out`
- Active module state must be visually strong and easy to spot.

### 5.3 Top bar structure
- Breadcrumbs
- Page title and short subtitle
- Optional search or quick jump entry point
- Theme toggle
- User menu

### 5.4 Page templates
- Overview page: for dashboard and top-level SLA overview
- List workspace: for tickets, approvals, assets, and export history
- Detail workspace: for ticket detail, approval detail, and asset detail

## 6. Visual System
### 6.1 Theme model
The design system must define semantic tokens at the application level for both light and dark mode. Token categories:
- App background
- Surface background
- Elevated surface
- Primary text
- Secondary text
- Muted text
- Subtle border
- Strong border
- Accent
- Success
- Warning
- Danger
- Info

Theme switching requirements:
- Support `light`, `dark`, and `system`
- Store user preference locally
- Apply theme before app paint when possible to reduce flash

### 6.2 Typography
- Use one primary sans-serif font family with strong readability at small sizes and enough character for a modern product UI.
- Use one mono font only for identifiers, ticket numbers, and technical metadata where useful.
- Establish consistent type roles: page title, section title, table header, body, helper text, badge text.

### 6.3 Spacing and density
- Dashboard sections may be compact but must maintain clear grouping.
- Form and detail pages should use more generous spacing.
- Tables should remain data-dense but avoid cramped row height and low-contrast text.

### 6.4 Component primitives
Shared primitives to standardize:
- App shell
- Sidebar navigation item
- Breadcrumbs
- Page header
- Card and section container
- Button variants
- Input, select, textarea, checkbox
- Status badge
- Table wrapper
- Empty state
- Loading state
- Inline validation and alert state

## 7. Module-Level UX Requirements
### 7.1 Dashboard
- Show only metrics that support action.
- Prioritize open ticket load, pending approvals, SLA risk, and recent breaches.
- Make quick actions visible but secondary to operational signal.
- Group related widgets into clearly titled sections.

### 7.2 Tickets
- Ticket list must be scan-first with clear filters, row hierarchy, and visible status and priority.
- Ticket detail must be work-first:
  - top summary with key metadata
  - action panel for the next valid transition
  - timeline and supporting details in a separate secondary area
- Ticket create and edit pages should feel focused, not overloaded.

### 7.3 Approvals
- Pending approval list must emphasize what needs a decision now.
- Approval detail must keep ticket context close to the decision controls.
- Approve and reject actions should be visually distinct and safe.

### 7.4 SLA
- SLA dashboard should communicate health, risk, and breaches quickly.
- KPI cards must distinguish neutral metrics from urgent metrics.
- Breach lists should support fast triage and click-through to related tickets.

### 7.5 Assets
- Separate asset inventory browsing from asset creation.
- Asset detail should surface assignment state, history, and status changes clearly.
- Assignment and status actions should live in focused action panels instead of mixed table/form layouts.

### 7.6 Reporting
- Keep reporting workflow linear:
  - request export
  - monitor job status
  - open or download result
- Reporting pages should be simpler and calmer than operational workspaces.

## 8. Copy and Language Rules
- Primary UI language is Indonesian.
- Use English technical terms only where they are standard or materially clearer, such as `dashboard`, `approval`, `export`, and `SLA breach`.
- Avoid inconsistent mixing of casual Indonesian and literal English translations in the same section.
- Section headings and button labels should be short and action-oriented.

## 9. Accessibility and Readability
- Maintain strong text/background contrast in both themes.
- Avoid relying on color alone for status meaning; pair with labels or icons where needed.
- Ensure keyboard access for navigation, forms, drawers, and menus.
- Keep body text and table text readable without zoom on desktop.
- Empty states and validation messages must explain what the user can do next.

## 10. Technical Constraints
- Preserve existing Laravel + Inertia route contracts unless a later implementation plan explicitly includes route adjustments.
- Reuse module boundaries already established under `resources/js/modules/*`.
- Centralize theme and layout primitives under shared frontend modules.
- Avoid hardcoded per-page theme values when a semantic token can express the same intent.
- Prefer incremental migration over a one-shot rewrite.

## 11. Frontend Rework Waves
### Wave FE-1: Design Foundation
Purpose:
- Build semantic tokens, theme switching, app shell, shared layout primitives, and reusable form/table/status components.

Outputs:
- New app shell with sidebar and top bar
- Light/dark/system theme support
- Shared design primitives

Verification:
- Frontend component coverage for shell and theme state
- Smoke coverage for core authenticated pages
- Successful frontend build

Commit guidance:
- `feat(ui): add app shell and semantic theme tokens`
- `test(ui): add shell and theme coverage`

### Wave FE-2: Dashboard and Navigation
Purpose:
- Rework dashboard and complete global navigation behavior using the new shell.

Outputs:
- New dashboard structure
- Role-aware sidebar navigation
- Improved page context and quick actions

Verification:
- Role navigation assertions
- Dashboard page rendering coverage
- Smoke checks for navigation paths

Commit guidance:
- `feat(dashboard): rework dashboard workspace`
- `test(dashboard): add dashboard experience coverage`

### Wave FE-3: Tickets and Approvals
Purpose:
- Rework the highest-value operational workflows first.

Outputs:
- New ticket list, detail, create, and edit flows
- New approval list and decision workspace

Verification:
- Feature tests for page access remain green
- Frontend tests for transition panel and approval decision states
- Build passes

Commit guidance:
- `feat(tickets): rework ticket workspaces`
- `feat(approvals): rework approval workspaces`
- `test(frontend): cover ticket and approval flows`

### Wave FE-4: SLA and Assets
Purpose:
- Apply the established workspace patterns to SLA and asset management.

Outputs:
- Reworked SLA overview and breach list
- Reworked asset inventory, detail, assignment, and create flow separation

Verification:
- Render tests for KPI, list, detail, and action panels
- Empty, loading, and error state coverage
- Build passes

Commit guidance:
- `feat(sla): rework sla workspaces`
- `feat(assets): rework asset workspaces`
- `test(frontend): cover sla and asset flows`

### Wave FE-5: Reporting and Hardening
Purpose:
- Finish reporting UX and polish the full product for consistency and release readiness.

Outputs:
- Reworked export request, history, and download pages
- Copywriting pass
- Theme consistency pass
- Accessibility and state hardening

Verification:
- Full frontend smoke suite
- Full build
- Manual QA checklist for light and dark mode
- Role journey regression remains green

Commit guidance:
- `feat(reporting): rework export workspaces`
- `fix(ui): harden states and accessibility`
- `docs(frontend): add qa checklist updates`

## 12. Testing Strategy
- Add focused frontend tests around shared shell, theme state, and module interaction states.
- Keep backend feature coverage as the guardrail for authorization and route behavior.
- Use smoke tests to ensure all main pages still render for the right roles.
- Add targeted regression coverage for critical interactions rather than relying only on snapshots.
- Include light and dark mode checks in manual QA for every frontend wave.

## 13. Git and Delivery Rules
- One frontend wave may contain multiple commits, but commits must stay coherent by concern.
- Avoid mixing unrelated module redesigns in one commit.
- Every wave must end with explicit verification commands and a PASS gate before moving forward.
- Do not begin a later frontend wave before the current wave shell, tests, and build gates are green.

## 14. Risks and Mitigations
- Risk: design inconsistency during migration.
  Mitigation: complete shared foundation before reworking module pages.

- Risk: visual improvements regress workflow behavior.
  Mitigation: preserve backend contract tests and add module-level interaction coverage.

- Risk: dark mode becomes an afterthought.
  Mitigation: enforce token-based theming from Wave FE-1 rather than patching later.

- Risk: mixed layout patterns survive across modules.
  Mitigation: enforce the three page templates and shared primitives in the implementation plan.

## 15. Approval for Planning
This document is the approved design basis for a dedicated frontend rework plan. The next artifact should be an implementation plan that decomposes the frontend rework into executable waves, exact file targets, tests, verification commands, and commit checkpoints.
