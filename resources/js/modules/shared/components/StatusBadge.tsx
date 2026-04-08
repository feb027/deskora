import { PropsWithChildren } from 'react';

type StatusTone = 'neutral' | 'success' | 'warning' | 'danger';

const toneClasses: Record<StatusTone, string> = {
    neutral: 'bg-[var(--color-surface-elevated)] text-[var(--color-text)]',
    success: 'bg-[var(--color-success-soft)] text-[var(--color-success)]',
    warning: 'bg-[var(--color-warning-soft)] text-[var(--color-warning)]',
    danger: 'bg-[var(--color-danger-soft)] text-[var(--color-danger)]',
};

type StatusBadgeProps = PropsWithChildren<{
    tone?: StatusTone;
}>;

export function StatusBadge({ tone = 'neutral', children }: StatusBadgeProps) {
    return (
        <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${toneClasses[tone]}`}>{children}</span>
    );
}
