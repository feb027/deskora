import { Link } from '@inertiajs/react';
import { EmptyState } from '@/modules/shared/components/EmptyState';
import { SectionCard } from '@/modules/shared/components/SectionCard';
import { StatusBadge } from '@/modules/shared/components/StatusBadge';

type DashboardTicket = {
    id: number;
    ticket_number: string;
    title: string;
    priority: string;
    status: string;
    requester_name?: string | null;
    assignee_name?: string | null;
};

type DashboardApproval = {
    id: number;
    ticket_id: number;
    state: string;
    level: number;
    version: number;
    ticket?: {
        id: number;
        ticket_number: string;
        title: string;
        priority: string;
        status: string;
    } | null;
};

type DashboardQueuePanelProps = {
    tickets: DashboardTicket[];
    approvals: DashboardApproval[];
};

function priorityTone(priority: string): 'neutral' | 'warning' | 'danger' {
    if (priority === 'high' || priority === 'critical') {
        return 'danger';
    }

    if (priority === 'medium') {
        return 'warning';
    }

    return 'neutral';
}

function approvalTone(state: string): 'neutral' | 'warning' | 'danger' {
    if (state.startsWith('pending')) {
        return 'warning';
    }

    if (state.startsWith('rejected')) {
        return 'danger';
    }

    return 'neutral';
}

export function DashboardQueuePanel({ tickets, approvals }: DashboardQueuePanelProps) {
    return (
        <SectionCard
            title="Butuh Tindakan"
            description="Daftar kerja yang paling mungkin dibuka berikutnya dari dashboard."
        >
            <div className="grid gap-5 xl:grid-cols-2">
                <div>
                    <div className="mb-3 flex items-center justify-between gap-3">
                        <h4 className="text-sm font-semibold text-[var(--color-text)]">Ticket terbaru</h4>
                        <Link href="/tickets" className="text-sm font-medium text-[var(--color-accent)] hover:underline">
                            Lihat semua
                        </Link>
                    </div>
                    {tickets.length === 0 ? (
                        <EmptyState
                            title="Belum ada ticket"
                            description="Ticket baru atau yang terakhir diperbarui akan muncul di sini."
                        />
                    ) : (
                        <div className="space-y-3">
                            {tickets.map((ticket) => (
                                <Link
                                    key={ticket.id}
                                    href={`/tickets/${ticket.id}`}
                                    className="block rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 transition-colors duration-200 hover:border-[var(--color-accent)]"
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">
                                                {ticket.ticket_number}
                                            </p>
                                            <p className="mt-1 truncate text-sm font-semibold text-[var(--color-text)]">
                                                {ticket.title}
                                            </p>
                                        </div>
                                        <StatusBadge tone={priorityTone(ticket.priority)}>{ticket.priority}</StatusBadge>
                                    </div>
                                    <p className="mt-2 text-sm text-[var(--color-text-muted)]">
                                        Status {ticket.status} • Req {ticket.requester_name ?? '-'} • Asg {ticket.assignee_name ?? '-'}
                                    </p>
                                </Link>
                            ))}
                        </div>
                    )}
                </div>

                <div>
                    <div className="mb-3 flex items-center justify-between gap-3">
                        <h4 className="text-sm font-semibold text-[var(--color-text)]">Approval pending</h4>
                        <Link href="/approvals/pending" className="text-sm font-medium text-[var(--color-accent)] hover:underline">
                            Buka queue
                        </Link>
                    </div>
                    {approvals.length === 0 ? (
                        <EmptyState
                            title="Approval aman"
                            description="Tidak ada approval yang perlu keputusan saat ini."
                        />
                    ) : (
                        <div className="space-y-3">
                            {approvals.map((approval) => (
                                <Link
                                    key={approval.id}
                                    href={`/approvals/${approval.id}`}
                                    className="block rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 transition-colors duration-200 hover:border-[var(--color-accent)]"
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">
                                                {approval.ticket?.ticket_number ?? `Ticket #${approval.ticket_id}`}
                                            </p>
                                            <p className="mt-1 truncate text-sm font-semibold text-[var(--color-text)]">
                                                {approval.ticket?.title ?? 'Approval menunggu keputusan'}
                                            </p>
                                        </div>
                                        <StatusBadge tone={approvalTone(approval.state)}>L{approval.level}</StatusBadge>
                                    </div>
                                    <p className="mt-2 text-sm text-[var(--color-text-muted)]">
                                        State {approval.state} • Priority {approval.ticket?.priority ?? '-'} • Versi {approval.version}
                                    </p>
                                </Link>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </SectionCard>
    );
}
