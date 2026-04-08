import { SectionCard } from '@/modules/shared/components/SectionCard';
import { StatusBadge } from '@/modules/shared/components/StatusBadge';
import { TicketSummary } from '@/modules/shared/types/domain';

function toneFromPriority(priority: string): 'neutral' | 'warning' | 'danger' {
    if (priority === 'high' || priority === 'critical') {
        return 'danger';
    }

    if (priority === 'medium') {
        return 'warning';
    }

    return 'neutral';
}

export function TicketSummaryPanel({ ticket }: { ticket: TicketSummary }) {
    return (
        <SectionCard title="Ringkasan Ticket" description="Informasi inti ticket agar keputusan berikutnya bisa diambil tanpa membaca semuanya dari awal.">
            <div className="flex flex-wrap gap-2">
                <StatusBadge tone={toneFromPriority(ticket.priority)}>{ticket.priority}</StatusBadge>
                <StatusBadge>{ticket.status}</StatusBadge>
                <StatusBadge>{ticket.ticket_type}</StatusBadge>
            </div>

            <div className="mt-5 grid gap-4 md:grid-cols-2">
                <div>
                    <p className="text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">Nomor Ticket</p>
                    <p className="mt-1 text-sm font-semibold text-[var(--color-text)]">{ticket.ticket_number}</p>
                </div>
                <div>
                    <p className="text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">Assignee</p>
                    <p className="mt-1 text-sm text-[var(--color-text)]">{ticket.assignee?.name ?? 'Belum ditugaskan'}</p>
                </div>
                <div>
                    <p className="text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">Requester</p>
                    <p className="mt-1 text-sm text-[var(--color-text)]">{ticket.requester?.name ?? '-'}</p>
                </div>
                <div>
                    <p className="text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">Terakhir diperbarui</p>
                    <p className="mt-1 text-sm text-[var(--color-text)]">{ticket.updated_at ?? '-'}</p>
                </div>
            </div>

            <div className="mt-5 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] p-4">
                <p className="text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">Deskripsi</p>
                <p className="mt-2 whitespace-pre-wrap text-sm leading-6 text-[var(--color-text)]">{ticket.description}</p>
            </div>
        </SectionCard>
    );
}
