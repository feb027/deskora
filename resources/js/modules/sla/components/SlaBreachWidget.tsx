import { SlaBreachRow } from '@/modules/sla/api/slaApi';

type SlaBreachWidgetProps = {
    breaches: SlaBreachRow[];
};

export function SlaBreachWidget({ breaches }: SlaBreachWidgetProps) {
    return (
        <section className="rounded-xl border border-slate-800 bg-slate-900/70 p-5">
            <h2 className="mb-4 text-sm font-semibold uppercase tracking-[0.14em] text-slate-300">Recent Breaches</h2>
            <div className="space-y-3">
                {breaches.length === 0 ? (
                    <p className="text-sm text-slate-400">Tidak ada breach saat ini.</p>
                ) : null}
                {breaches.map((row) => (
                    <article key={row.id} className="rounded-md border border-slate-800 bg-slate-900 p-3 text-sm text-slate-200">
                        <p>Timeline #{row.id} - Ticket #{row.ticket_id}</p>
                        <p className="text-xs text-slate-400">Due: {row.resolution_due_at ?? '-'} | Breached: {row.breached_resolution_at ?? '-'}</p>
                    </article>
                ))}
            </div>
        </section>
    );
}
