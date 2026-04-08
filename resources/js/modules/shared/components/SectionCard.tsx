import { PropsWithChildren } from 'react';

type SectionCardProps = PropsWithChildren<{
    title: string;
    description?: string;
}>;

export function SectionCard({ title, description, children }: SectionCardProps) {
    return (
        <section className="rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 shadow-[var(--shadow-card)]">
            <div className="mb-4">
                <h3 className="text-lg font-semibold text-[var(--color-text)]">{title}</h3>
                {description ? <p className="mt-1 text-sm text-[var(--color-text-muted)]">{description}</p> : null}
            </div>
            {children}
        </section>
    );
}
