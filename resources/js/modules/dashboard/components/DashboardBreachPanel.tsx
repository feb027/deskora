import { Link } from '@inertiajs/react';
import { EmptyState } from '@/modules/shared/components/EmptyState';
import { SectionCard } from '@/modules/shared/components/SectionCard';
import { StatusBadge } from '@/modules/shared/components/StatusBadge';

type DashboardBreach = {
    id: number;
    ticket_id: number;
    state: string;
    resolution_due_at?: string | null;
    breached_resolution_at?: string | null;
    ticket?: {
        id: number;
        ticket_number: string;
        title: string;
        status: string;
    } | null;
};

type DashboardBreachPanelProps = {
    breaches: DashboardBreach[];
};

function formatTimestamp(value?: string | null): string {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
}

export function DashboardBreachPanel({ breaches }: DashboardBreachPanelProps) {
    return (
        <SectionCard
            title="SLA Breach Terbaru"
            description="Kasus yang sudah melewati due time agar bisa segera di-triage atau dieskalasi."
        >
            {breaches.length === 0 ? (
                <EmptyState
                    title="Belum ada SLA breach"
                    description="Ketika ada breach terbaru, tiket terkait akan muncul di panel ini."
                />
            ) : (
                <div className="grid gap-3 lg:grid-cols-2">
                    {breaches.map((breach) => (
                        <Link
                            key={breach.id}
                            href={`/tickets/${breach.ticket_id}`}
                            className="block rounded-2xl border border-[var(--color-danger)] bg-[var(--color-danger-soft)] px-4 py-4 transition-opacity duration-200 hover:opacity-90"
                        >
                            <div className="flex items-start justify-between gap-3">
                                <div className="min-w-0">
                                    <p className="text-xs uppercase tracking-[0.16em] text-[var(--color-danger)]">
                                        {breach.ticket?.ticket_number ?? `Ticket #${breach.ticket_id}`}
                                    </p>
                                    <p className="mt-1 truncate text-sm font-semibold text-[var(--color-text)]">
                                        {breach.ticket?.title ?? 'SLA breach'}
                                    </p>
                                </div>
                                <StatusBadge tone="danger">Breach</StatusBadge>
                            </div>
                            <p className="mt-3 text-sm text-[var(--color-text-muted)]">
                                Status {breach.ticket?.status ?? breach.state} • Due {formatTimestamp(breach.resolution_due_at)}
                            </p>
                            <p className="mt-1 text-sm text-[var(--color-danger)]">
                                Tembus batas pada {formatTimestamp(breach.breached_resolution_at)}
                            </p>
                        </Link>
                    ))}
                </div>
            )}
        </SectionCard>
    );
}
