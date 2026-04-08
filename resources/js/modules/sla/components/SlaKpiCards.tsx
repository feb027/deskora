import { SlaMetrics } from '@/modules/sla/api/slaApi';

type SlaKpiCardsProps = {
    metrics: SlaMetrics;
};

export function SlaKpiCards({ metrics }: SlaKpiCardsProps) {
    const cards = [
        { label: 'Active', value: metrics.active },
        { label: 'Paused', value: metrics.paused },
        { label: 'Breached', value: metrics.breached },
        { label: 'Completed', value: metrics.completed },
    ];

    return (
        <section className="grid gap-3 md:grid-cols-4">
            {cards.map((card) => (
                <article key={card.label} className="rounded-xl border border-slate-800 bg-slate-900/70 p-4">
                    <p className="text-xs uppercase tracking-[0.14em] text-slate-400">{card.label}</p>
                    <p className="mt-2 text-2xl font-semibold text-emerald-300">{card.value}</p>
                </article>
            ))}
        </section>
    );
}
