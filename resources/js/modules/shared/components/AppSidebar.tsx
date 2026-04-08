import { Link, usePage } from '@inertiajs/react';
import { buildRoleNavigation, isRoleNavigationItemActive, type RoleNavigationItem } from '@/modules/shared/bootstrap/roleNavigation';
import { PageProps } from '@/types';

function SidebarIcon({ icon }: { icon: RoleNavigationItem['icon'] }) {
    const common = 'h-4 w-4';

    switch (icon) {
        case 'ticket':
            return (
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="1.5" className={common} aria-hidden="true">
                    <path d="M2.5 4.5h11v2a1.5 1.5 0 0 0 0 3v2h-11v-2a1.5 1.5 0 0 0 0-3v-2Z" />
                    <path d="M6 4.5v7" strokeDasharray="1.5 1.5" />
                </svg>
            );
        case 'approval':
            return (
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="1.5" className={common} aria-hidden="true">
                    <path d="M3 8l3 3 7-7" />
                    <path d="M13 8v4H3V4h6" />
                </svg>
            );
        case 'pulse':
            return (
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="1.5" className={common} aria-hidden="true">
                    <path d="M2 8h2l1.5-3 3 6 1.5-3H14" />
                </svg>
            );
        case 'asset':
            return (
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="1.5" className={common} aria-hidden="true">
                    <rect x="3" y="3" width="10" height="10" rx="2" />
                    <path d="M6 6h4M6 8h4M6 10h2" />
                </svg>
            );
        case 'report':
            return (
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="1.5" className={common} aria-hidden="true">
                    <path d="M4 13V3m4 10V6m4 7V8" />
                </svg>
            );
        case 'home':
        default:
            return (
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="1.5" className={common} aria-hidden="true">
                    <path d="M2.5 7.5 8 3l5.5 4.5" />
                    <path d="M4 6.5V13h8V6.5" />
                </svg>
            );
    }
}

export function AppSidebar() {
    const page = usePage<PageProps>();
    const { auth } = page.props;
    const navItems = buildRoleNavigation(auth?.roles ?? []);
    const currentUrl = page.url ?? '';

    return (
        <aside className="hidden border-r border-[var(--color-border)] bg-[var(--color-surface)] lg:flex lg:min-h-screen lg:flex-col">
            <div className="border-b border-[var(--color-border)] px-6 py-6">
                <p className="font-mono text-xs uppercase tracking-[0.28em] text-[var(--color-accent)]">Deskora</p>
                <p className="mt-3 text-sm leading-6 text-[var(--color-text-muted)]">
                    Workspace operasional untuk helpdesk, approval, SLA, dan asset.
                </p>
            </div>

            <nav aria-label="Main navigation" className="flex-1 space-y-2 px-4 py-5">
                {navItems.map((item) => {
                    const active = isRoleNavigationItemActive(item, currentUrl);

                    return (
                        <Link
                            key={item.href}
                            href={item.href}
                            aria-label={item.label}
                            aria-current={active ? 'page' : undefined}
                            className={`grid grid-cols-[20px_minmax(0,1fr)] items-start gap-3 rounded-2xl border px-4 py-3 transition-colors duration-200 ${
                                active
                                    ? 'border-[var(--color-accent)] bg-[var(--color-surface-elevated)] text-[var(--color-accent)]'
                                    : 'border-transparent text-[var(--color-text)] hover:border-[var(--color-border)] hover:bg-[var(--color-surface-elevated)] hover:text-[var(--color-accent)]'
                            }`}
                        >
                            <span className="mt-0.5"><SidebarIcon icon={item.icon} /></span>
                            <span className="min-w-0">
                                <span className="block text-sm font-semibold">{item.label}</span>
                                <span aria-hidden="true" className={`mt-1 block text-xs leading-5 ${active ? 'text-[var(--color-accent)]' : 'text-[var(--color-text-muted)]'}`}>
                                    {item.summary}
                                </span>
                            </span>
                        </Link>
                    );
                })}
            </nav>

            <div className="border-t border-[var(--color-border)] px-4 py-5">
                <Link
                    href={route('profile.edit')}
                    className="block rounded-2xl px-4 py-3 text-sm text-[var(--color-text-muted)] transition-colors duration-200 hover:bg-[var(--color-surface-elevated)] hover:text-[var(--color-text)]"
                >
                    Profile
                </Link>
            </div>
        </aside>
    );
}
