import { SlaBreachRow } from '@/modules/sla/api/slaApi';
import { EmptyState } from '@/modules/shared/components/EmptyState';
import { SectionCard } from '@/modules/shared/components/SectionCard';
import { Link } from '@inertiajs/react';

type SlaBreachWidgetProps = {
    breaches: SlaBreachRow[];
};

export function SlaBreachWidget({ breaches }: SlaBreachWidgetProps) {
    return (
        <SectionCard
            title="Perlu Ditindaklanjuti"
            description="Breach terbaru yang perlu dibuka dan ditriage dari dashboard."
        >
            <div className="space-y-3">
                {breaches.length === 0 ? (
                    <EmptyState
                        title="Tidak ada breach saat ini"
                        description="Ketika ada SLA breach baru, kasusnya akan muncul di panel ini."
                    />
                ) : null}
                {breaches.map((row) => (
                    <Link
                        key={row.id}
                        href={route('tickets.show', row.ticket_id)}
                        className="block rounded-2xl border border-[var(--color-danger)] bg-[var(--color-danger-soft)] p-4 text-sm text-[var(--color-text)] transition-opacity duration-200 hover:opacity-90"
                    >
                        <p className="font-semibold">Timeline #{row.id} • Ticket #{row.ticket_id}</p>
                        <p className="mt-2 text-xs text-[var(--color-text-muted)]">
                            Due: {row.resolution_due_at ?? '-'} • Breached: {row.breached_resolution_at ?? '-'}
                        </p>
                    </Link>
                ))}
            </div>
        </SectionCard>
    );
}
