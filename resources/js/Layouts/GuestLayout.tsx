import ApplicationLogo from '@/Components/ApplicationLogo';
import { Link } from '@inertiajs/react';
import { PropsWithChildren } from 'react';

export default function Guest({ children }: PropsWithChildren) {
    return (
        <div className="min-h-screen bg-[var(--color-app)] text-[var(--color-text)]">
            <main className="mx-auto flex min-h-screen max-w-6xl items-center px-4 py-10 lg:grid lg:grid-cols-[1.1fr_0.9fr] lg:gap-12">
                <section className="relative hidden overflow-hidden rounded-[2rem] border border-[var(--color-border)] bg-[var(--color-surface)] p-10 shadow-[var(--shadow-card)] lg:block">
                    <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(31,94,255,0.14),transparent_28%),radial-gradient(circle_at_100%_20%,rgba(15,139,109,0.14),transparent_26%)]" />
                    <div className="relative">
                        <Link href={route('login')} className="inline-flex items-center gap-4">
                            <ApplicationLogo className="h-14 w-14 fill-current text-[var(--color-accent)]" />
                            <span>
                                <span className="block font-mono text-[11px] uppercase tracking-[0.24em] text-[var(--color-accent)]">
                                    Deskora
                                </span>
                                <span className="mt-1 block text-sm text-[var(--color-text-muted)]">
                                    IT Helpdesk, Asset, dan SLA Workspace
                                </span>
                            </span>
                        </Link>

                        <div className="mt-14 max-w-xl">
                            <p className="text-xs uppercase tracking-[0.22em] text-[var(--color-accent)]">Access Workspace</p>
                            <h1 className="mt-4 text-4xl font-semibold leading-tight text-[var(--color-text)]">
                                Masuk ke ruang kerja operasional yang lebih rapi dan mudah dipantau.
                            </h1>
                            <p className="mt-5 text-base leading-7 text-[var(--color-text-muted)]">
                                Gunakan akses ini untuk ticketing, approval, SLA, asset, dan reporting dalam satu sistem
                                kerja yang konsisten.
                            </p>
                        </div>
                    </div>
                </section>

                <section className="w-full max-w-xl justify-self-end">
                    <div className="mb-6 text-center lg:hidden">
                        <Link href={route('login')} className="inline-flex items-center justify-center">
                            <ApplicationLogo className="h-14 w-14 fill-current text-[var(--color-accent)]" />
                        </Link>
                        <p className="mt-3 font-mono text-[11px] uppercase tracking-[0.22em] text-[var(--color-accent)]">Deskora</p>
                        <p className="mt-1 text-sm text-[var(--color-text-muted)]">IT Helpdesk, Asset, dan SLA Workspace</p>
                    </div>

                    <div className="rounded-[2rem] border border-[var(--color-border)] bg-[var(--color-surface)] px-6 py-6 shadow-[var(--shadow-card)] lg:px-8 lg:py-8">
                        {children}
                    </div>
                </section>
            </main>
        </div>
    );
}
