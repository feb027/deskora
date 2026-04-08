import { Link } from '@inertiajs/react';

type PageHeaderProps = {
    eyebrow?: string;
    title: string;
    description?: string;
    primaryAction?: {
        label: string;
        href: string;
    };
};

export function PageHeader({ eyebrow, title, description, primaryAction }: PageHeaderProps) {
    return (
        <div className="mb-6 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                {eyebrow ? <p className="text-xs uppercase tracking-[0.22em] text-[var(--color-accent)]">{eyebrow}</p> : null}
                <h2 className="mt-2 text-3xl font-semibold text-[var(--color-text)]">{title}</h2>
                {description ? <p className="mt-2 max-w-3xl text-sm text-[var(--color-text-muted)]">{description}</p> : null}
            </div>

            {primaryAction ? (
                <Link
                    href={primaryAction.href}
                    className="inline-flex items-center justify-center rounded-2xl border border-[var(--color-accent)] bg-[var(--color-accent)] px-4 py-2 text-sm font-semibold text-white transition-opacity duration-200 hover:opacity-90"
                >
                    {primaryAction.label}
                </Link>
            ) : null}
        </div>
    );
}
