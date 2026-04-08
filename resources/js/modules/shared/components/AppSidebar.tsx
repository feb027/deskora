import { Link, usePage } from '@inertiajs/react';
import { buildRoleNavigation } from '@/modules/shared/bootstrap/roleNavigation';
import { PageProps } from '@/types';

export function AppSidebar() {
    const page = usePage<PageProps>();
    const { auth } = page.props;
    const navItems = buildRoleNavigation(auth?.roles ?? []);
    const currentUrl = page.url ?? '';

    return (
        <aside className="hidden border-r border-[var(--color-border)] bg-[var(--color-surface)] lg:flex lg:min-h-screen lg:flex-col">
            <div className="border-b border-[var(--color-border)] px-6 py-6">
                <p className="font-mono text-xs uppercase tracking-[0.28em] text-[var(--color-accent)]">Deskora</p>
                <p className="mt-3 text-sm text-[var(--color-text-muted)]">Workspace operasional untuk helpdesk, approval, SLA, dan asset.</p>
            </div>

            <nav aria-label="Main navigation" className="flex-1 space-y-2 px-4 py-5">
                {navItems.map((item) => (
                    <Link
                        key={item.href}
                        href={item.href}
                        aria-current={currentUrl.startsWith(item.href) ? 'page' : undefined}
                        className={`flex items-center rounded-2xl px-4 py-3 text-sm font-medium transition-colors duration-200 ${
                            currentUrl.startsWith(item.href)
                                ? 'bg-[var(--color-surface-elevated)] text-[var(--color-accent)]'
                                : 'text-[var(--color-text)] hover:bg-[var(--color-surface-elevated)] hover:text-[var(--color-accent)]'
                        }`}
                    >
                        {item.label}
                    </Link>
                ))}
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
