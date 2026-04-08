import { SlaMetrics } from '@/modules/sla/api/slaApi';
import { StatusBadge } from '@/modules/shared/components/StatusBadge';

type SlaKpiCardsProps = {
    metrics: SlaMetrics;
};

export function SlaKpiCards({ metrics }: SlaKpiCardsProps) {
    const cards = [
        { label: 'Timer aktif', value: metrics.active, tone: 'neutral' as const },
        { label: 'Timer paused', value: metrics.paused, tone: 'warning' as const },
        { label: 'SLA breach', value: metrics.breached, tone: 'danger' as const },
        { label: 'Selesai', value: metrics.completed, tone: 'success' as const },
    ];

    return (
        <section className="grid gap-3 md:grid-cols-2">
            {cards.map((card) => (
                <article key={card.label} className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)]">
                    <div className="flex items-start justify-between gap-3">
                        <p className="text-sm font-medium text-[var(--color-text)]">{card.label}</p>
                        <StatusBadge tone={card.tone}>{card.value}</StatusBadge>
                    </div>
                    <p className="mt-4 text-3xl font-semibold text-[var(--color-text)]">{card.value}</p>
                </article>
            ))}
        </section>
    );
}
