import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { buildRoleNavigation, isRoleNavigationItemActive } from '@/modules/shared/bootstrap/roleNavigation';
import { readThemePreference, syncThemePreference, ThemePreference } from '@/modules/shared/theme/theme-store';
import { PageProps } from '@/types';

type AppTopbarProps = {
    title: string;
    subtitle?: string;
};

const themeOptions: ThemePreference[] = ['light', 'dark', 'system'];

export function AppTopbar({ title, subtitle }: AppTopbarProps) {
    const page = usePage<PageProps>();
    const { auth } = page.props;
    const navItems = buildRoleNavigation(auth?.roles ?? []);
    const currentUrl = page.url ?? '';
    const [theme, setTheme] = useState<ThemePreference>(() => readThemePreference());
    const [mobileNavOpen, setMobileNavOpen] = useState(false);

    useEffect(() => {
        return syncThemePreference(theme);
    }, [theme]);

    return (
        <header className="sticky top-0 z-20 border-b border-[var(--color-border)] bg-[color:rgb(from_var(--color-app)_r_g_b_/_0.9)] backdrop-blur">
            <div className="flex flex-col gap-4 px-4 py-4 lg:flex-row lg:items-center lg:justify-between lg:px-8">
                <div className="flex min-w-0 items-start gap-4">
                    <button
                        type="button"
                        aria-label="Menu navigasi"
                        onClick={() => setMobileNavOpen((open) => !open)}
                        className="inline-flex rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2 text-sm text-[var(--color-text)] transition-colors duration-200 hover:border-[var(--color-accent)] hover:text-[var(--color-accent)] lg:hidden"
                    >
                        Menu
                    </button>
                    <div className="min-w-0">
                        <p className="text-xs uppercase tracking-[0.22em] text-[var(--color-accent)]">Workspace</p>
                        <h1 className="mt-1 text-2xl font-semibold text-[var(--color-text)]">{title}</h1>
                        {subtitle ? <p className="mt-1 text-sm text-[var(--color-text-muted)]">{subtitle}</p> : null}
                    </div>
                </div>

                <div className="flex flex-col gap-3 lg:items-end">
                    <div className="inline-flex rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-1">
                        {themeOptions.map((option) => (
                            <button
                                key={option}
                                type="button"
                                onClick={() => setTheme(option)}
                                className={`rounded-xl px-3 py-1.5 text-xs font-medium capitalize transition-colors duration-200 ${
                                    theme === option
                                        ? 'bg-[var(--color-accent)] text-white'
                                        : 'text-[var(--color-text-muted)] hover:text-[var(--color-text)]'
                                }`}
                            >
                                {option}
                            </button>
                        ))}
                    </div>

                    <div className="flex items-center gap-3 text-right">
                        <div>
                            <p className="text-sm font-medium text-[var(--color-text)]">{auth?.user?.name ?? 'Unknown User'}</p>
                            <p className="text-xs text-[var(--color-text-muted)]">{auth?.user?.email ?? '-'}</p>
                        </div>
                        <Link
                            href={route('logout')}
                            method="post"
                            as="button"
                            className="cursor-pointer rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2 text-sm text-[var(--color-text)] transition-colors duration-200 hover:border-[var(--color-accent)] hover:text-[var(--color-accent)]"
                        >
                            Log Out
                        </Link>
                    </div>
                </div>
            </div>

            {mobileNavOpen ? (
                <div className="border-t border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-4 lg:hidden">
                    <nav aria-label="Mobile navigation" className="space-y-2">
                        {navItems.map((item) => {
                            const active = isRoleNavigationItemActive(item, currentUrl);

                            return (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    aria-current={active ? 'page' : undefined}
                                    className={`block rounded-2xl px-4 py-3 text-sm transition-colors duration-200 ${
                                        active
                                            ? 'bg-[var(--color-surface-elevated)] text-[var(--color-accent)]'
                                            : 'text-[var(--color-text)] hover:bg-[var(--color-surface-elevated)] hover:text-[var(--color-accent)]'
                                    }`}
                                >
                                    <span className="block font-medium">{item.label}</span>
                                    <span className="mt-1 block text-xs text-[var(--color-text-muted)]">{item.summary}</span>
                                </Link>
                            );
                        })}
                        <Link
                            href={route('profile.edit')}
                            className="block rounded-2xl px-4 py-3 text-sm text-[var(--color-text)] transition-colors duration-200 hover:bg-[var(--color-surface-elevated)] hover:text-[var(--color-accent)]"
                        >
                            Profile
                        </Link>
                    </nav>
                </div>
            ) : null}
        </header>
    );
}
