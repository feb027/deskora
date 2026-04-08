import { Link, usePage } from '@inertiajs/react';
import { PropsWithChildren } from 'react';
import { buildRoleNavigation } from '@/modules/shared/bootstrap/roleNavigation';
import { PageProps } from '@/types';

type AppShellProps = PropsWithChildren<{
    title: string;
    subtitle?: string;
}>;

export function AppShell({ title, subtitle, children }: AppShellProps) {
    const { auth } = usePage<PageProps>().props;
    const roles = auth?.roles ?? [];
    const navItems = buildRoleNavigation(roles);

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100">
            <header className="sticky top-0 z-20 border-b border-slate-800/90 bg-slate-950/90 backdrop-blur">
                <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-4">
                    <div>
                        <p className="font-mono text-xs uppercase tracking-[0.22em] text-emerald-400">Deskora</p>
                        <h1 className="text-lg font-semibold text-slate-100">{title}</h1>
                        {subtitle ? <p className="text-sm text-slate-400">{subtitle}</p> : null}
                    </div>
                    <div className="text-right text-xs text-slate-300">
                        <p className="font-medium">{auth?.user?.name ?? 'Unknown User'}</p>
                        <p className="text-slate-400">{auth?.user?.email ?? '-'}</p>
                    </div>
                </div>
                <nav className="mx-auto flex max-w-7xl flex-wrap gap-2 px-4 pb-4">
                    {navItems.map((item) => (
                        <Link
                            key={item.href}
                            href={item.href}
                            className="rounded-md border border-slate-800 bg-slate-900 px-3 py-1.5 text-sm text-slate-300 transition-colors duration-200 hover:border-emerald-500/60 hover:text-emerald-300"
                        >
                            {item.label}
                        </Link>
                    ))}
                    <Link
                        href={route('profile.edit')}
                        className="rounded-md border border-slate-800 bg-slate-900 px-3 py-1.5 text-sm text-slate-300 transition-colors duration-200 hover:border-emerald-500/60 hover:text-emerald-300"
                    >
                        Profile
                    </Link>
                    <Link
                        href={route('logout')}
                        method="post"
                        as="button"
                        className="cursor-pointer rounded-md border border-emerald-500/60 bg-emerald-500/10 px-3 py-1.5 text-sm text-emerald-200 transition-colors duration-200 hover:bg-emerald-500/20"
                    >
                        Log Out
                    </Link>
                </nav>
            </header>

            <main className="mx-auto max-w-7xl px-4 py-6">{children}</main>
        </div>
    );
}
