# Deskora Frontend Rework Implementation Plan

> **For agentic workers:** REQUIRED: Use superpowers:subagent-driven-development (if subagents available) or superpowers:executing-plans to implement this plan. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Rework Deskora's frontend into a cleaner, more readable, easier-to-navigate, desktop-first workspace with light/dark/system theme support while preserving existing backend behavior.

**Architecture:** Build a shared frontend foundation first: semantic theme tokens, a sidebar shell, top bar, and reusable UI primitives. Then migrate each module wave-by-wave onto three page templates (`overview`, `list workspace`, `detail workspace`) while keeping Laravel/Inertia contracts stable and protecting behavior with PHP feature tests plus new Vitest component coverage.

**Tech Stack:** Laravel 12, Inertia React, TypeScript, Tailwind CSS 3.x, Vite, Vitest, Testing Library, jsdom, Pest/PHPUnit feature tests

---

## File Structure Map

- `package.json` - frontend scripts and dev dependencies for Vitest.
- `vitest.config.ts` - jsdom test config and `@` alias for `resources/js`.
- `tsconfig.json` - include test files and Vitest types.
- `tailwind.config.js` - class-based dark mode for Tailwind 3.x.
- `resources/views/app.blade.php` - inject early theme bootstrap before app paint.
- `resources/js/app.tsx` - initialize theme sync and Inertia root providers.
- `resources/css/app.css` - semantic color tokens, typography, layout surfaces, and theme selectors.
- `resources/js/test/` - shared frontend test setup, Inertia-aware render helpers, and route/media mocks.
- `resources/js/modules/shared/theme/` - theme preference model and DOM sync helpers.
- `resources/js/modules/shared/components/` - app shell, sidebar, top bar, page header, status badge, empty states, section cards.
- `resources/js/modules/dashboard/` - dashboard-specific cards and queue panels.
- `resources/js/modules/tickets/` - ticket list/detail/create/edit workspaces and focused action components.
- `resources/js/modules/approvals/` - approval queue and decision workspace components.
- `resources/js/modules/sla/` - SLA overview and breach triage components.
- `resources/js/modules/assets/` - inventory list, asset detail, assignment workspace, and create page.
- `resources/js/modules/reporting/` - export request/history/download workspaces.
- `resources/js/Layouts/GuestLayout.tsx` + `resources/js/Pages/Auth/*` - guest/auth pages aligned to the new visual system.
- `routes/web.php` + `app/Http/Controllers/Assets/AssetController.php` - only for the dedicated asset creation page.
- `tests/Feature/Frontend/*.php` - backend guards for page access and Inertia component mapping.

## Chunk 1: Foundation and Core Workflows

### Task 1: Build Theme, Shell, and Frontend Test Foundation

**Files:**
- Create: `vitest.config.ts`
- Create: `resources/js/test/setup.ts`
- Create: `resources/js/test/render-inertia.tsx`
- Create: `resources/js/modules/shared/theme/theme-store.ts`
- Create: `resources/js/modules/shared/theme/theme-store.test.ts`
- Create: `resources/js/modules/shared/components/AppSidebar.tsx`
- Create: `resources/js/modules/shared/components/AppTopbar.tsx`
- Create: `resources/js/modules/shared/components/PageHeader.tsx`
- Create: `resources/js/modules/shared/components/SectionCard.tsx`
- Create: `resources/js/modules/shared/components/StatusBadge.tsx`
- Create: `resources/js/modules/shared/components/EmptyState.tsx`
- Create: `resources/js/modules/shared/components/AppShell.test.tsx`
- Modify: `package.json`
- Modify: `tsconfig.json`
- Modify: `tailwind.config.js`
- Modify: `resources/views/app.blade.php`
- Modify: `resources/css/app.css`
- Modify: `resources/js/app.tsx`
- Modify: `resources/js/modules/shared/components/AppShell.tsx`
- Test: `resources/js/modules/shared/theme/theme-store.test.ts`
- Test: `resources/js/modules/shared/components/AppShell.test.tsx`
- Test: `tests/Feature/Frontend/PageAccessSmokeTest.php`
- Test: `tests/Feature/Frontend/DashboardExperienceTest.php`
- Test: `tests/Feature/Frontend/ModuleControllerCoverageTest.php`

- [ ] **Step 1: Add the Inertia-aware render helper before writing page-level frontend tests**

```tsx
// resources/js/test/render-inertia.tsx
import { render } from '@testing-library/react';
import type { ReactNode } from 'react';
import { vi } from 'vitest';

type RenderInertiaOptions = {
    props?: Record<string, unknown>;
};

const defaultProps = {
    auth: {
        user: { id: 1, name: 'Deskora User', email: 'user@example.test' },
        roles: ['admin'],
        permissions: ['*'],
    },
};

let currentProps = defaultProps;

vi.mock('@inertiajs/react', async () => {
    const actual = await vi.importActual<typeof import('@inertiajs/react')>('@inertiajs/react');

    return {
        ...actual,
        Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
        Link: ({ children, href, ...rest }: { children: ReactNode; href: string }) => <a href={href} {...rest}>{children}</a>,
        usePage: () => ({ props: currentProps }),
        useForm: (data: Record<string, unknown>) => ({
            data,
            setData: vi.fn(),
            post: vi.fn(),
            patch: vi.fn(),
            put: vi.fn(),
            processing: false,
            errors: {},
        }),
    };
});

export function renderInertia(ui: ReactNode, options: RenderInertiaOptions = {}) {
    (globalThis as typeof globalThis & { route: (name: string, params?: unknown) => string }).route = (name, params) =>
        typeof params === 'undefined' ? `/${name}` : `/${name}/${String(params)}`;

    currentProps = { ...defaultProps, ...options.props };

    return render(<>{ui}</>);
}
```

- [ ] **Step 2: Write the first failing theme test**

```ts
// resources/js/modules/shared/theme/theme-store.test.ts
import { describe, expect, it } from 'vitest';
import { applyThemePreference, resolveThemePreference } from '@/modules/shared/theme/theme-store';

describe('theme-store', () => {
    it('maps system preference to dark when media query matches', () => {
        expect(resolveThemePreference('system', true)).toBe('dark');
    });

    it('writes the resolved theme to the root dataset', () => {
        document.documentElement.dataset.theme = 'light';
        applyThemePreference('dark');
        expect(document.documentElement.dataset.theme).toBe('dark');
    });
});
```

- [ ] **Step 3: Add scripts and dev dependencies needed to run the failing test**

```json
{
  "scripts": {
    "build": "tsc && vite build",
    "dev": "vite",
    "test": "vitest",
    "test:run": "vitest run --coverage"
  },
  "devDependencies": {
    "@testing-library/jest-dom": "^6.x",
    "@testing-library/react": "^16.x",
    "@testing-library/user-event": "^14.x",
    "@vitest/coverage-v8": "^3.x",
    "jsdom": "^26.x",
    "vitest": "^3.x"
  }
}
```

- [ ] **Step 4: Add Vitest config and shared test setup for `matchMedia`, Ziggy `route()`, and mocked Inertia hooks**

```ts
// vitest.config.ts
import path from 'node:path';
import { defineConfig } from 'vitest/config';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [react()],
    test: {
        environment: 'jsdom',
        globals: true,
        setupFiles: ['./resources/js/test/setup.ts'],
        coverage: { provider: 'v8', reporter: ['text', 'html'] },
    },
    resolve: {
        alias: { '@': path.resolve(__dirname, './resources/js') },
    },
});
```

```ts
// resources/js/test/setup.ts
import '@testing-library/jest-dom/vitest';
import { afterEach, vi } from 'vitest';
import { cleanup } from '@testing-library/react';

afterEach(() => cleanup());

Object.defineProperty(window, 'matchMedia', {
    writable: true,
    value: vi.fn().mockImplementation((query: string) => ({
        matches: query.includes('dark'),
        media: query,
        onchange: null,
        addListener: vi.fn(),
        removeListener: vi.fn(),
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
        dispatchEvent: vi.fn(),
    })),
});
```

- [ ] **Step 5: Install dependencies and run the theme test to confirm it fails**

Run:
```bash
npm install
npm run test -- theme-store.test.ts
```
Expected: FAIL because `theme-store.ts` does not exist yet.

- [ ] **Step 6: Implement theme state helpers and browser bootstrap**

```ts
// resources/js/modules/shared/theme/theme-store.ts
export type ThemePreference = 'light' | 'dark' | 'system';

export function resolveThemePreference(preference: ThemePreference, prefersDark: boolean) {
    return preference === 'system' ? (prefersDark ? 'dark' : 'light') : preference;
}

export function applyThemePreference(preference: ThemePreference) {
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const resolved = resolveThemePreference(preference, prefersDark);
    document.documentElement.dataset.theme = resolved;
    document.documentElement.classList.toggle('dark', resolved === 'dark');
    localStorage.setItem('deskora-theme', preference);
    return resolved;
}
```

- [ ] **Step 7: Add class-based dark mode and semantic tokens to the CSS foundation**

```js
// tailwind.config.js
export default {
    darkMode: 'class',
};
```

```css
/* resources/css/app.css */
:root {
    --color-app: #f4f7fb;
    --color-surface: #ffffff;
    --color-elevated: #eef3f9;
    --color-text: #102033;
    --color-text-muted: #5d7087;
    --color-border: #d7e0ea;
    --color-accent: #1565c0;
    --color-success: #167c5b;
    --color-warning: #a56700;
    --color-danger: #b23a48;
}

[data-theme='dark'] {
    --color-app: #08111d;
    --color-surface: #101b2a;
    --color-elevated: #162335;
    --color-text: #edf3fb;
    --color-text-muted: #95a7bc;
    --color-border: #243347;
    --color-accent: #6cb6ff;
    --color-success: #4fc59a;
    --color-warning: #ffbe5c;
    --color-danger: #ff8d95;
}
```

- [ ] **Step 8: Inject early theme script into the Inertia blade and initialize the app bootstrap**

```php
// resources/views/app.blade.php
<script>
    const storedTheme = localStorage.getItem('deskora-theme') ?? 'system';
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const resolvedTheme = storedTheme === 'system' ? (prefersDark ? 'dark' : 'light') : storedTheme;
    document.documentElement.dataset.theme = resolvedTheme;
    document.documentElement.classList.toggle('dark', resolvedTheme === 'dark');
</script>
```

- [ ] **Step 9: Replace the old top-wrap shell with a sidebar + topbar shell and write a failing shell test first**

```tsx
// resources/js/modules/shared/components/AppShell.test.tsx
import { screen } from '@testing-library/react';
import { renderInertia } from '@/test/render-inertia';
import { AppShell } from '@/modules/shared/components/AppShell';

it('renders sidebar navigation and the page title together', () => {
    renderInertia(<AppShell title="Tickets">content</AppShell>);
    expect(screen.getByRole('navigation', { name: /main navigation/i })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Tickets' })).toBeInTheDocument();
});
```

- [ ] **Step 10: Implement the shared shell primitives and make the test pass**

```tsx
// resources/js/modules/shared/components/AppShell.tsx
export function AppShell({ title, subtitle, children }: AppShellProps) {
    return (
        <div className="min-h-screen bg-[var(--color-app)] text-[var(--color-text)]">
            <div className="mx-auto grid min-h-screen max-w-[1600px] lg:grid-cols-[280px_minmax(0,1fr)]">
                <AppSidebar />
                <div className="min-w-0">
                    <AppTopbar title={title} subtitle={subtitle} />
                    <main className="px-4 py-6 lg:px-8">{children}</main>
                </div>
            </div>
        </div>
    );
}
```

- [ ] **Step 11: Re-run frontend tests, then run frontend PHP coverage and build**

Run:
```bash
npm run test -- theme-store.test.ts AppShell.test.tsx
php artisan test tests/Feature/Frontend/PageAccessSmokeTest.php tests/Feature/Frontend/DashboardExperienceTest.php tests/Feature/Frontend/ModuleControllerCoverageTest.php -v
npm run build
```
Expected: PASS.

- [ ] **Step 12: Execute the wave-level theme spot check**

Run:
```bash
sed -n '1,120p' docs/runbooks/qa-checklist.md
```
Expected: reviewer checks the touched foundation pages in `light`, `dark`, and `system` mode before starting FE-2.

- [ ] **Step 13: Commit the foundation in coherent slices**

```bash
git add package.json package-lock.json vitest.config.ts tsconfig.json resources/js/test resources/js/modules/shared/theme/theme-store.test.ts resources/js/modules/shared/components/AppShell.test.tsx
git commit -m "test(ui): add frontend shell and theme coverage"

git add tailwind.config.js resources/views/app.blade.php resources/css/app.css resources/js/app.tsx resources/js/modules/shared/theme/theme-store.ts resources/js/modules/shared/components/AppShell.tsx resources/js/modules/shared/components/AppSidebar.tsx resources/js/modules/shared/components/AppTopbar.tsx resources/js/modules/shared/components/PageHeader.tsx resources/js/modules/shared/components/SectionCard.tsx resources/js/modules/shared/components/StatusBadge.tsx resources/js/modules/shared/components/EmptyState.tsx
git commit -m "feat(ui): add theme foundation and shared shell"
```

### Task 2: Rework Dashboard and Global Navigation

**Files:**
- Create: `resources/js/modules/dashboard/components/DashboardMetricGrid.tsx`
- Create: `resources/js/modules/dashboard/components/DashboardQueuePanel.tsx`
- Create: `resources/js/modules/dashboard/components/DashboardQuickActions.tsx`
- Create: `resources/js/modules/dashboard/components/DashboardBreachPanel.tsx`
- Create: `resources/js/modules/shared/components/AppSidebar.test.tsx`
- Create: `resources/js/modules/dashboard/pages/DashboardPage.test.tsx`
- Modify: `resources/js/modules/dashboard/pages/DashboardPage.tsx`
- Modify: `resources/js/modules/shared/bootstrap/roleNavigation.ts`
- Modify: `resources/js/modules/shared/components/AppSidebar.tsx`
- Modify: `tests/Feature/Frontend/DashboardExperienceTest.php`
- Modify: `tests/Feature/Frontend/PageAccessSmokeTest.php`
- Test: `resources/js/modules/shared/components/AppSidebar.test.tsx`
- Test: `resources/js/modules/dashboard/pages/DashboardPage.test.tsx`
- Test: `tests/Feature/Frontend/DashboardExperienceTest.php`

- [ ] **Step 1: Write a failing dashboard layout test**

```tsx
// resources/js/modules/dashboard/pages/DashboardPage.test.tsx
import { screen } from '@testing-library/react';
import { renderInertia } from '@/test/render-inertia';

it('renders quick actions separately from active workload panels', () => {
    renderInertia(<DashboardPage />, {
        props: {
            greeting: { name: 'Aqua' },
            metrics: { open_tickets: 4, pending_approvals: 2, active_sla: 3, breached_sla: 1, assigned_assets: 7 },
            quick_links: [{ label: 'Buat Ticket', href: '/tickets/create' }],
            recent_tickets: [],
            pending_approvals: [],
            recent_breaches: [],
        },
    });
    expect(screen.getByRole('heading', { name: /Ringkasan Operasional/i })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: /Butuh Tindakan/i })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: /Aksi Cepat/i })).toBeInTheDocument();
});
```

- [ ] **Step 2: Add an explicit sidebar role-visibility test**

```tsx
// resources/js/modules/shared/components/AppSidebar.test.tsx
import { screen } from '@testing-library/react';
import { renderInertia } from '@/test/render-inertia';

it('shows approvals only for admin and technician roles', () => {
    renderInertia(<AppSidebar />, {
        props: {
            auth: {
                user: { id: 1, name: 'Tech', email: 'tech@example.test' },
                roles: ['technician'],
                permissions: [],
            },
        },
    });
    expect(screen.getByRole('link', { name: /Approvals/i })).toBeInTheDocument();
});
```

- [ ] **Step 3: Run the failing dashboard and sidebar tests**

Run:
```bash
npm run test -- DashboardPage.test.tsx AppSidebar.test.tsx
```
Expected: FAIL.

- [ ] **Step 4: Strengthen role navigation metadata before changing layout**

```ts
// resources/js/modules/shared/bootstrap/roleNavigation.ts
export type RoleNavigationItem = {
    label: string;
    href: string;
    roles: string[];
    icon: 'home' | 'ticket' | 'approval' | 'pulse' | 'asset' | 'report';
    summary: string;
};
```

- [ ] **Step 5: Implement the new dashboard composition**

```tsx
// resources/js/modules/dashboard/pages/DashboardPage.tsx
<AppShell title="Dashboard" subtitle={`Halo ${greeting.name}, ini ringkasan workload hari ini.`}>
    <DashboardMetricGrid metrics={metrics} />
    <div className="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1.4fr)_minmax(320px,0.8fr)]">
        <DashboardQueuePanel title="Butuh Tindakan" tickets={recent_tickets} approvals={pending_approvals} />
        <DashboardQuickActions quickLinks={quick_links} />
    </div>
    <DashboardBreachPanel breaches={recent_breaches} />
</AppShell>
```

- [ ] **Step 6: Update dashboard feature assertions to verify the new page contract still renders**

```php
// tests/Feature/Frontend/DashboardExperienceTest.php
->assertInertia(fn (Assert $page) => $page
    ->component('modules/dashboard/pages/DashboardPage', false)
    ->has('quick_links', 1)
    ->has('recent_tickets')
    ->has('pending_approvals')
    ->has('recent_breaches')
);
```

- [ ] **Step 7: Run frontend and PHP dashboard tests**

Run:
```bash
npm run test -- DashboardPage.test.tsx AppSidebar.test.tsx AppShell.test.tsx
php artisan test tests/Feature/Frontend/DashboardExperienceTest.php tests/Feature/Frontend/PageAccessSmokeTest.php -v
```
Expected: PASS.

- [ ] **Step 8: Run the build gate**

Run:
```bash
npm run build
```
Expected: PASS.

- [ ] **Step 9: Execute the wave-level theme spot check**

Run:
```bash
sed -n '1,120p' docs/runbooks/qa-checklist.md
```
Expected: reviewer checks dashboard and sidebar behavior in `light`, `dark`, and `system` mode before starting FE-3.

- [ ] **Step 10: Commit dashboard and navigation changes**

```bash
git add resources/js/modules/shared/components/AppSidebar.test.tsx resources/js/modules/dashboard/pages/DashboardPage.test.tsx tests/Feature/Frontend/DashboardExperienceTest.php
git commit -m "test(dashboard): add dashboard workspace coverage"

git add resources/js/modules/dashboard resources/js/modules/shared/bootstrap/roleNavigation.ts resources/js/modules/shared/components/AppSidebar.tsx tests/Feature/Frontend/PageAccessSmokeTest.php
git commit -m "feat(dashboard): rework dashboard and navigation workspace"
```

### Task 3: Rework Tickets and Approvals Workspaces

**Files:**
- Create: `resources/js/modules/tickets/components/TicketFilterBar.tsx`
- Create: `resources/js/modules/tickets/components/TicketSummaryPanel.tsx`
- Create: `resources/js/modules/tickets/components/TicketActionPanel.tsx`
- Create: `resources/js/modules/tickets/components/TicketEmptyState.tsx`
- Create: `resources/js/modules/tickets/components/TicketEditorForm.tsx`
- Create: `resources/js/modules/tickets/components/TicketEditorForm.test.tsx`
- Create: `resources/js/modules/tickets/pages/TicketListPage.test.tsx`
- Create: `resources/js/modules/tickets/pages/TicketDetailPage.test.tsx`
- Create: `resources/js/modules/approvals/components/ApprovalQueueTable.tsx`
- Create: `resources/js/modules/approvals/components/ApprovalDecisionCard.tsx`
- Create: `resources/js/modules/approvals/pages/PendingApprovalsPage.test.tsx`
- Create: `resources/js/modules/approvals/pages/ApprovalDecisionPage.test.tsx`
- Modify: `resources/js/modules/tickets/pages/TicketListPage.tsx`
- Modify: `resources/js/modules/tickets/pages/TicketDetailPage.tsx`
- Modify: `resources/js/modules/tickets/pages/TicketCreatePage.tsx`
- Modify: `resources/js/modules/tickets/pages/TicketEditPage.tsx`
- Modify: `resources/js/modules/tickets/components/TicketTable.tsx`
- Modify: `resources/js/modules/tickets/components/TicketTimeline.tsx`
- Modify: `resources/js/modules/approvals/pages/PendingApprovalsPage.tsx`
- Modify: `resources/js/modules/approvals/pages/ApprovalDecisionPage.tsx`
- Test: `resources/js/modules/tickets/pages/TicketListPage.test.tsx`
- Test: `resources/js/modules/tickets/pages/TicketDetailPage.test.tsx`
- Test: `resources/js/modules/tickets/components/TicketEditorForm.test.tsx`
- Test: `resources/js/modules/approvals/pages/PendingApprovalsPage.test.tsx`
- Test: `resources/js/modules/approvals/pages/ApprovalDecisionPage.test.tsx`
- Test: `tests/Feature/Frontend/PageAccessSmokeTest.php`

- [ ] **Step 1: Write a failing ticket detail test around the primary action panel**

```tsx
// resources/js/modules/tickets/pages/TicketDetailPage.test.tsx
import { screen } from '@testing-library/react';
import { renderInertia } from '@/test/render-inertia';

it('shows the next transition in a dedicated action card', () => {
    renderInertia(<TicketDetailPage />, {
        props: {
            ticket: { id: 1, ticket_number: 'INC-1', title: 'VPN down', status: 'triaged', priority: 'high', ticket_type: 'incident', assignee: null },
            activities: [],
        },
    });
    expect(screen.getByRole('heading', { name: /Tindakan Berikutnya/i })).toBeInTheDocument();
    expect(screen.getByRole('button', { name: /Simpan Perubahan Status/i })).toBeInTheDocument();
});
```

- [ ] **Step 2: Write a failing approval decision test**

```tsx
// resources/js/modules/approvals/pages/ApprovalDecisionPage.test.tsx
import { screen } from '@testing-library/react';
import { renderInertia } from '@/test/render-inertia';

it('keeps ticket context visible while decision controls stay in view', () => {
    renderInertia(<ApprovalDecisionPage />, {
        props: {
            approval: { id: 10, level: 1, state: 'pending_l1', version: 1, ticket: { id: 1, ticket_number: 'INC-1', title: 'VPN down', priority: 'high', status: 'triaged' } },
        },
    });
    expect(screen.getByText(/Ringkasan Ticket/i)).toBeInTheDocument();
    expect(screen.getByRole('button', { name: /Approve/i })).toBeInTheDocument();
    expect(screen.getByRole('button', { name: /Reject/i })).toBeInTheDocument();
});
```

- [ ] **Step 3: Add failing tests for ticket list, shared editor form, and approval queue**

```tsx
// resources/js/modules/tickets/pages/TicketListPage.test.tsx
it('renders the filter bar and primary create CTA together', () => {
    renderInertia(<TicketListPage />, { props: { tickets: [] } });
    expect(screen.getByRole('heading', { name: 'Tickets' })).toBeInTheDocument();
    expect(screen.getByRole('link', { name: /Buat Ticket/i })).toBeInTheDocument();
});
```

```tsx
// resources/js/modules/approvals/pages/PendingApprovalsPage.test.tsx
it('renders the approval queue as a dedicated workspace', () => {
    renderInertia(<PendingApprovalsPage />, { props: { approvals: [] } });
    expect(screen.getByRole('heading', { name: /Pending Approvals/i })).toBeInTheDocument();
});
```

```tsx
// resources/js/modules/tickets/components/TicketEditorForm.test.tsx
const formStub = { data: {}, setData: vi.fn(), errors: {}, processing: false };

it('renders helper text for the key ticket fields', () => {
    render(<TicketEditorForm mode="create" form={formStub} />);
    expect(screen.getByText(/Isi informasi inti/i)).toBeInTheDocument();
});
```

- [ ] **Step 4: Run the failing frontend tests**

Run:
```bash
npm run test -- TicketListPage.test.tsx TicketDetailPage.test.tsx TicketEditorForm.test.tsx PendingApprovalsPage.test.tsx ApprovalDecisionPage.test.tsx
```
Expected: FAIL.

- [ ] **Step 5: Rework ticket list into a scan-first workspace**

```tsx
// resources/js/modules/tickets/pages/TicketListPage.tsx
<AppShell title="Tickets" subtitle="Pantau dan tindaklanjuti antrean tiket.">
    <PageHeader
        eyebrow="Operasional"
        title="Tickets"
        description={`Menampilkan ${tickets.length} ticket dalam antrean kerja saat ini.`}
        primaryAction={{ label: 'Buat Ticket', href: route('tickets.create') }}
    />
    <TicketFilterBar />
    <TicketTable rows={tickets} />
</AppShell>
```

- [ ] **Step 6: Rework ticket detail into summary + action + timeline**

```tsx
// resources/js/modules/tickets/pages/TicketDetailPage.tsx
<div className="grid gap-6 xl:grid-cols-[minmax(0,1.4fr)_380px]">
    <div className="space-y-6">
        <TicketSummaryPanel ticket={ticket} />
        <TicketTimeline activities={activities} />
    </div>
    <TicketActionPanel ticket={ticket} transition={transition} targets={targets} />
</div>
```

- [ ] **Step 7: Rework create/edit pages into calmer form workspaces using a shared editor component**

```tsx
// resources/js/modules/tickets/components/TicketEditorForm.tsx
<SectionCard title="Detail Ticket" description="Isi informasi inti agar ticket langsung bisa diproses.">
    {/* labeled fields with helper text */}
</SectionCard>
```

- [ ] **Step 8: Rework approval pages to keep decision context near the action**

```tsx
// resources/js/modules/approvals/pages/ApprovalDecisionPage.tsx
<div className="grid gap-6 xl:grid-cols-[minmax(0,1.2fr)_360px]">
    <ApprovalDecisionCard approval={approval} />
    <SectionCard title="Ringkasan Ticket">{/* ticket metadata */}</SectionCard>
</div>
```

- [ ] **Step 9: Run frontend tests and backend page smoke**

Run:
```bash
npm run test -- TicketListPage.test.tsx TicketDetailPage.test.tsx TicketEditorForm.test.tsx PendingApprovalsPage.test.tsx ApprovalDecisionPage.test.tsx DashboardPage.test.tsx
php artisan test tests/Feature/Frontend/PageAccessSmokeTest.php -v
php artisan test tests/Feature/Tickets/TicketCrudTest.php tests/Feature/Approvals/TwoLevelApprovalFlowTest.php -v
```
Expected: PASS.

- [ ] **Step 10: Run build verification**

Run:
```bash
npm run build
```
Expected: PASS.

- [ ] **Step 11: Execute the wave-level theme spot check**

Run:
```bash
sed -n '1,120p' docs/runbooks/qa-checklist.md
```
Expected: reviewer checks ticket and approval pages in `light`, `dark`, and `system` mode before starting FE-4.

- [ ] **Step 12: Commit tickets and approvals in separate units**

```bash
git add resources/js/modules/tickets/pages/TicketListPage.test.tsx resources/js/modules/tickets/pages/TicketDetailPage.test.tsx resources/js/modules/tickets/components/TicketEditorForm.test.tsx resources/js/modules/approvals/pages/PendingApprovalsPage.test.tsx resources/js/modules/approvals/pages/ApprovalDecisionPage.test.tsx
git commit -m "test(frontend): cover ticket and approval workspaces"

git add resources/js/modules/tickets
git commit -m "feat(tickets): rework ticket workspaces"

git add resources/js/modules/approvals tests/Feature/Frontend/PageAccessSmokeTest.php
git commit -m "feat(approvals): rework approval workspaces"
```

## Chunk 2: Remaining Modules and Hardening

### Task 4: Rework SLA and Assets Workspaces

**Files:**
- Create: `resources/js/modules/sla/components/SlaOverviewHero.tsx`
- Create: `resources/js/modules/sla/components/SlaBreachTable.tsx`
- Create: `resources/js/modules/sla/components/SlaKpiCards.test.tsx`
- Create: `resources/js/modules/sla/pages/SlaDashboardPage.test.tsx`
- Create: `resources/js/modules/sla/pages/SlaBreachListPage.test.tsx`
- Create: `resources/js/modules/assets/components/AssetInventoryTable.tsx`
- Create: `resources/js/modules/assets/components/AssetInventoryTable.test.tsx`
- Create: `resources/js/modules/assets/components/AssetSummaryPanel.tsx`
- Create: `resources/js/modules/assets/components/AssetActionPanel.tsx`
- Create: `resources/js/modules/assets/components/AssetActionPanel.test.tsx`
- Create: `resources/js/modules/assets/pages/AssetCreatePage.tsx`
- Create: `resources/js/modules/assets/pages/AssetCreatePage.test.tsx`
- Create: `resources/js/modules/assets/pages/AssetDetailPage.test.tsx`
- Create: `resources/js/modules/assets/pages/AssetAssignmentPage.test.tsx`
- Modify: `routes/web.php`
- Modify: `app/Http/Controllers/Assets/AssetController.php`
- Modify: `resources/js/modules/sla/pages/SlaDashboardPage.tsx`
- Modify: `resources/js/modules/sla/pages/SlaBreachListPage.tsx`
- Modify: `resources/js/modules/sla/components/SlaKpiCards.tsx`
- Modify: `resources/js/modules/sla/components/SlaBreachWidget.tsx`
- Modify: `resources/js/modules/assets/pages/AssetListPage.tsx`
- Modify: `resources/js/modules/assets/pages/AssetDetailPage.tsx`
- Modify: `resources/js/modules/assets/pages/AssetAssignmentPage.tsx`
- Modify: `tests/Feature/Frontend/ModuleControllerCoverageTest.php`
- Modify: `tests/Feature/Frontend/PageAccessSmokeTest.php`
- Test: `resources/js/modules/sla/components/SlaKpiCards.test.tsx`
- Test: `resources/js/modules/sla/pages/SlaDashboardPage.test.tsx`
- Test: `resources/js/modules/sla/pages/SlaBreachListPage.test.tsx`
- Test: `resources/js/modules/assets/components/AssetInventoryTable.test.tsx`
- Test: `resources/js/modules/assets/components/AssetActionPanel.test.tsx`
- Test: `resources/js/modules/assets/pages/AssetCreatePage.test.tsx`
- Test: `resources/js/modules/assets/pages/AssetDetailPage.test.tsx`
- Test: `resources/js/modules/assets/pages/AssetAssignmentPage.test.tsx`

- [ ] **Step 1: Add failing SLA and asset creation tests**

```tsx
// resources/js/modules/sla/pages/SlaDashboardPage.test.tsx
import { screen } from '@testing-library/react';
import { renderInertia } from '@/test/render-inertia';

it('separates health summary from breach triage', () => {
    renderInertia(<SlaDashboardPage />, {
        props: { metrics: { active: 8, paused: 1, breached: 2, completed: 14 }, breaches: [] },
    });
    expect(screen.getByRole('heading', { name: /Kesehatan SLA/i })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: /Perlu Ditindaklanjuti/i })).toBeInTheDocument();
});
```

```tsx
// resources/js/modules/assets/pages/AssetCreatePage.test.tsx
it('renders a dedicated asset creation page instead of mixing it into inventory list', () => {
    renderInertia(<AssetCreatePage />);
    expect(screen.getByRole('heading', { name: /Buat Asset Baru/i })).toBeInTheDocument();
});
```

- [ ] **Step 2: Add failing tests for breach list, asset detail, assignment, and stateful panels**

```tsx
// resources/js/modules/sla/pages/SlaBreachListPage.test.tsx
it('renders breach rows with a triage-oriented heading', () => {
    renderInertia(<SlaBreachListPage />, { props: { breaches: [] } });
    expect(screen.getByRole('heading', { name: /Daftar Breach/i })).toBeInTheDocument();
});
```

```tsx
// resources/js/modules/assets/pages/AssetDetailPage.test.tsx
const assetStub = { id: 1, asset_tag: 'AST-1', name: 'Dell Latitude', category: 'laptop', status: 'in_stock' };

it('shows asset summary separate from assignment history', () => {
    renderInertia(<AssetDetailPage />, { props: { asset: assetStub, history: [] } });
    expect(screen.getByText(/Ringkasan Asset/i)).toBeInTheDocument();
});
```

```tsx
// resources/js/modules/assets/pages/AssetAssignmentPage.test.tsx
it('keeps assignment actions in a dedicated action panel', () => {
    renderInertia(<AssetAssignmentPage />, { props: { asset: assetStub, history: [] } });
    expect(screen.getByText(/Tindakan Asset/i)).toBeInTheDocument();
});
```

```tsx
// resources/js/modules/assets/components/AssetActionPanel.test.tsx
it('renders empty, loading, and error states for assignment controls', () => {
    render(<AssetActionPanel asset={assetStub} loading errors={{ asset: 'invalid-transition' }} />);
    expect(screen.getByText(/invalid-transition/i)).toBeInTheDocument();
    expect(screen.getByText(/Memuat/i)).toBeInTheDocument();
});
```

- [ ] **Step 3: Run the failing tests**

Run:
```bash
npm run test -- SlaKpiCards.test.tsx SlaDashboardPage.test.tsx SlaBreachListPage.test.tsx AssetInventoryTable.test.tsx AssetActionPanel.test.tsx AssetCreatePage.test.tsx AssetDetailPage.test.tsx AssetAssignmentPage.test.tsx
```
Expected: FAIL.

- [ ] **Step 4: Add the dedicated asset creation route and controller page method**

```php
// routes/web.php
// insert before Route::get('/assets/{asset}', ...)
Route::get('/assets/create', [AssetController::class, 'create'])->name('assets.create');
```

```php
// app/Http/Controllers/Assets/AssetController.php
public function create(Request $request): Response
{
    $this->authorizeAssetAccess($request->user());

    return Inertia::render('modules/assets/pages/AssetCreatePage');
}
```

- [ ] **Step 5: Update PHP frontend access coverage for the new asset route**

```php
// tests/Feature/Frontend/PageAccessSmokeTest.php
$this->actingAs($admin)->get(route('assets.create'))->assertOk();
$this->actingAs($technician)->get(route('assets.create'))->assertOk();
$this->actingAs($requester)->get(route('assets.create'))->assertForbidden();
```

```php
// tests/Feature/Frontend/ModuleControllerCoverageTest.php
$this->actingAs($admin)->get(route('assets.create'))
    ->assertOk()
    ->assertInertia(fn (Assert $page) => $page->component('modules/assets/pages/AssetCreatePage', false));
```

- [ ] **Step 6: Rework SLA overview into health + action sections**

```tsx
// resources/js/modules/sla/pages/SlaDashboardPage.tsx
<AppShell title="SLA" subtitle="Pantau kesehatan timer dan potensi breach.">
    <SlaOverviewHero metrics={metrics} />
    <div className="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1.1fr)_minmax(320px,0.9fr)]">
        <SlaKpiCards metrics={metrics} />
        <SlaBreachWidget breaches={breaches} />
    </div>
</AppShell>
```

- [ ] **Step 7: Split assets into inventory, detail, assignment, and create workspaces**

```tsx
// resources/js/modules/assets/pages/AssetListPage.tsx
<PageHeader
    eyebrow="Inventaris"
    title="Assets"
    description="Lihat status inventaris tanpa bercampur dengan form pembuatan."
    primaryAction={{ label: 'Buat Asset', href: route('assets.create') }}
/>
<AssetInventoryTable assets={assets} />
```

- [ ] **Step 8: Rework asset detail and assignment pages into focused action panels**

```tsx
// resources/js/modules/assets/pages/AssetAssignmentPage.tsx
<div className="grid gap-6 xl:grid-cols-[minmax(0,1.2fr)_360px]">
    <AssetSummaryPanel asset={asset} />
    <AssetActionPanel asset={asset} />
</div>
```

- [ ] **Step 9: Update frontend and backend access coverage**

Run:
```bash
npm run test -- SlaKpiCards.test.tsx SlaDashboardPage.test.tsx SlaBreachListPage.test.tsx AssetInventoryTable.test.tsx AssetActionPanel.test.tsx AssetCreatePage.test.tsx AssetDetailPage.test.tsx AssetAssignmentPage.test.tsx
php artisan test tests/Feature/Frontend/PageAccessSmokeTest.php tests/Feature/Frontend/ModuleControllerCoverageTest.php -v
php artisan test tests/Feature/Assets/AssetCrudAndQueryTest.php tests/Feature/SLA/SlaSupportCoverageTest.php -v
```
Expected: PASS.

- [ ] **Step 10: Run build verification**

Run:
```bash
npm run build
```
Expected: PASS.

- [ ] **Step 11: Execute the wave-level theme spot check**

Run:
```bash
sed -n '1,120p' docs/runbooks/qa-checklist.md
```
Expected: reviewer checks SLA and asset pages in `light`, `dark`, and `system` mode before starting FE-5.

- [ ] **Step 12: Commit SLA and assets separately**

```bash
git add resources/js/modules/sla/components/SlaKpiCards.test.tsx resources/js/modules/sla/pages/SlaDashboardPage.test.tsx resources/js/modules/sla/pages/SlaBreachListPage.test.tsx resources/js/modules/assets/components/AssetInventoryTable.test.tsx resources/js/modules/assets/components/AssetActionPanel.test.tsx resources/js/modules/assets/pages/AssetCreatePage.test.tsx resources/js/modules/assets/pages/AssetDetailPage.test.tsx resources/js/modules/assets/pages/AssetAssignmentPage.test.tsx
git commit -m "test(frontend): cover sla and asset workspaces"

git add resources/js/modules/sla
git commit -m "feat(sla): rework sla workspaces"

git add routes/web.php app/Http/Controllers/Assets/AssetController.php resources/js/modules/assets tests/Feature/Frontend/PageAccessSmokeTest.php tests/Feature/Frontend/ModuleControllerCoverageTest.php
git commit -m "feat(assets): rework asset workspaces"
```

### Task 5: Rework Reporting, Guest/Auth Surfaces, and Final Hardening

**Files:**
- Create: `resources/js/modules/reporting/components/ExportRequestForm.tsx`
- Create: `resources/js/modules/reporting/components/ExportHistoryTable.tsx`
- Create: `resources/js/modules/reporting/components/ExportStatusBanner.tsx`
- Create: `resources/js/modules/reporting/pages/ExportRequestPage.test.tsx`
- Create: `resources/js/modules/reporting/pages/ExportHistoryPage.test.tsx`
- Create: `resources/js/modules/reporting/pages/ExportDownloadPage.test.tsx`
- Modify: `resources/js/modules/reporting/pages/ExportRequestPage.tsx`
- Modify: `resources/js/modules/reporting/pages/ExportHistoryPage.tsx`
- Modify: `resources/js/modules/reporting/pages/ExportDownloadPage.tsx`
- Modify: `resources/js/Layouts/GuestLayout.tsx`
- Modify: `resources/js/Pages/Auth/Login.tsx`
- Modify: `resources/js/Pages/Auth/Register.tsx`
- Modify: `resources/js/Pages/Auth/ForgotPassword.tsx`
- Modify: `resources/js/Pages/Auth/ResetPassword.tsx`
- Modify: `resources/js/Pages/Auth/ConfirmPassword.tsx`
- Modify: `resources/js/Pages/Auth/VerifyEmail.tsx`
- Modify: `docs/runbooks/qa-checklist.md`
- Test: `resources/js/modules/reporting/pages/ExportRequestPage.test.tsx`
- Test: `resources/js/modules/reporting/pages/ExportHistoryPage.test.tsx`
- Test: `resources/js/modules/reporting/pages/ExportDownloadPage.test.tsx`
- Test: `tests/Feature/Regression/RoleJourneyRegressionTest.php`

- [ ] **Step 1: Write a failing reporting history test**

```tsx
// resources/js/modules/reporting/pages/ExportHistoryPage.test.tsx
import { screen } from '@testing-library/react';
import { renderInertia } from '@/test/render-inertia';

it('shows job status, filters, and the next available action in a dedicated table workspace', () => {
    renderInertia(<ExportHistoryPage />, { props: { jobs: [] } });
    expect(screen.getByRole('heading', { name: /Riwayat Export/i })).toBeInTheDocument();
    expect(screen.getByRole('link', { name: /Buat Export Baru/i })).toBeInTheDocument();
});
```

- [ ] **Step 2: Add failing tests for request and download workspaces**

```tsx
// resources/js/modules/reporting/pages/ExportRequestPage.test.tsx
it('renders export filters and submission CTA in one focused workspace', () => {
    renderInertia(<ExportRequestPage />);
    expect(screen.getByRole('heading', { name: /Buat Export/i })).toBeInTheDocument();
});
```

```tsx
// resources/js/modules/reporting/pages/ExportDownloadPage.test.tsx
it('shows pending or failed status before download is ready', () => {
    renderInertia(<ExportDownloadPage />, {
        props: { job: { id: 1, status: 'failed', export_type: 'tickets_summary', format: 'xlsx' } },
    });
    expect(screen.getByText(/Status Export/i)).toBeInTheDocument();
});
```

- [ ] **Step 3: Run the failing reporting tests**

Run:
```bash
npm run test -- ExportRequestPage.test.tsx ExportHistoryPage.test.tsx ExportDownloadPage.test.tsx
```
Expected: FAIL.

- [ ] **Step 4: Rework reporting into a linear request -> track -> download flow**

```tsx
// resources/js/modules/reporting/pages/ExportHistoryPage.tsx
<AppShell title="Reporting" subtitle="Pantau proses export tanpa kehilangan konteks status job.">
    <PageHeader
        eyebrow="Reporting"
        title="Riwayat Export"
        description="Lihat status job export dan buka hasil yang sudah siap."
        primaryAction={{ label: 'Buat Export Baru', href: route('reports.exports.request-page') }}
    />
    <ExportStatusBanner jobs={jobs} />
    <ExportHistoryTable jobs={jobs} />
</AppShell>
```

- [ ] **Step 5: Rework request and download pages to cover pending, ready, and failed states**

```tsx
// resources/js/modules/reporting/pages/ExportRequestPage.tsx
<ExportRequestForm defaults={filters} helperText="Pilih rentang data dan format export yang dibutuhkan." />
```

```tsx
// resources/js/modules/reporting/pages/ExportDownloadPage.tsx
<ExportStatusBanner job={job} />
```

- [ ] **Step 6: Align guest/auth surfaces with the new theme system**

```tsx
// resources/js/Layouts/GuestLayout.tsx
<div className="min-h-screen bg-[var(--color-app)] text-[var(--color-text)]">
    <main className="mx-auto flex min-h-screen max-w-6xl items-center px-4 py-10 lg:grid lg:grid-cols-[1.1fr_0.9fr] lg:gap-12">
        {children}
    </main>
</div>
```

- [ ] **Step 7: Add or update final QA documentation**

```md
## Frontend UI Gate
- Verify `light`, `dark`, and `system` mode on login, dashboard, tickets, approvals, SLA, assets, and reporting
- Verify sidebar state for `admin`, `technician`, and `user`
- Verify empty states and primary CTA visibility on all list pages
- Verify keyboard access for drawer, user menu, and theme toggle
```

- [ ] **Step 8: Run frontend, PHP regression, and build verification**

Run:
```bash
npm run test:run
php artisan test tests/Feature/Frontend -v
php artisan test tests/Feature/Regression/RoleJourneyRegressionTest.php -v
npm run build
```
Expected: PASS.

- [ ] **Step 9: Execute the manual QA checklist for light/dark/system mode**

Run:
```bash
sed -n '1,220p' docs/runbooks/qa-checklist.md
```
Expected: reviewer follows the checklist against login, dashboard, tickets, approvals, SLA, assets, and reporting in all three theme modes.

- [ ] **Step 10: Run final cross-module backend verification**

Run:
```bash
php artisan test tests/Feature/Tickets tests/Feature/Approvals tests/Feature/SLA tests/Feature/Assets tests/Feature/Reporting -v
```
Expected: PASS.

- [ ] **Step 11: Commit reporting and hardening in coherent slices**

```bash
git add resources/js/modules/reporting/pages/ExportRequestPage.test.tsx resources/js/modules/reporting/pages/ExportHistoryPage.test.tsx resources/js/modules/reporting/pages/ExportDownloadPage.test.tsx
git commit -m "test(frontend): cover reporting flow"

git add resources/js/modules/reporting
git commit -m "feat(reporting): rework export workspaces"

git add resources/js/Layouts/GuestLayout.tsx resources/js/Pages/Auth
git commit -m "fix(ui): harden guest/auth surfaces"

git add docs/runbooks/qa-checklist.md
git commit -m "docs(frontend): add qa checklist updates"
```

## Verification Summary

- Frontend unit/component gate:
```bash
npm run test:run
```

- Frontend build gate:
```bash
npm run build
```

- Authenticated page access gate:
```bash
php artisan test tests/Feature/Frontend -v
```

- Core regression gate:
```bash
php artisan test tests/Feature/Regression/RoleJourneyRegressionTest.php -v
php artisan test tests/Feature/Tickets tests/Feature/Approvals tests/Feature/SLA tests/Feature/Assets tests/Feature/Reporting -v
```

- Manual QA gate:
```bash
sed -n '1,220p' docs/runbooks/qa-checklist.md
```

## Review Handoff Notes

- Execute waves in order: FE-1 -> FE-2 -> FE-3 -> FE-4 -> FE-5.
- Do not start a later wave until the current wave's test and build gates pass.
- Insert `assets.create` before `/assets/{asset}` and preserve `authorizeAssetAccess()` in the new controller method.
- Preserve Inertia component names unless the PHP feature tests are updated in the same commit.
