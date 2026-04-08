import { Link } from '@inertiajs/react';
import { EmptyState } from '@/modules/shared/components/EmptyState';
import { SectionCard } from '@/modules/shared/components/SectionCard';
import { StatusBadge } from '@/modules/shared/components/StatusBadge';
import { ApprovalSummary } from '@/modules/shared/types/domain';

function toneFromState(state: string): 'neutral' | 'warning' | 'danger' {
    if (state.startsWith('pending')) {
        return 'warning';
    }

    if (state.startsWith('rejected')) {
        return 'danger';
    }

    return 'neutral';
}

export function ApprovalQueueTable({ rows }: { rows: ApprovalSummary[] }) {
    return (
        <SectionCard
            title="Antrean keputusan"
            description="Approval yang masih menunggu keputusan agar workflow ticket tidak tertahan."
        >
            {rows.length === 0 ? (
                <EmptyState
                    title="Tidak ada approval pending"
                    description="Semua permintaan approval saat ini sudah ditindaklanjuti."
                />
            ) : (
                <div className="overflow-hidden rounded-2xl border border-[var(--color-border)]">
                    <table className="min-w-full divide-y divide-[var(--color-border)] text-sm">
                        <thead className="bg-[var(--color-surface-elevated)] text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">
                            <tr>
                                <th className="px-4 py-3 text-left">Approval</th>
                                <th className="px-4 py-3 text-left">Ticket</th>
                                <th className="px-4 py-3 text-left">Level</th>
                                <th className="px-4 py-3 text-left">State</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[var(--color-border)] text-[var(--color-text)]">
                            {rows.map((row) => (
                                <tr key={row.id} className="bg-[var(--color-surface)] transition-colors duration-200 hover:bg-[var(--color-surface-elevated)]">
                                    <td className="px-4 py-3">
                                        <Link href={route('approvals.show', row.id)} className="font-semibold text-[var(--color-accent)] hover:underline">
                                            APR-{row.id}
                                        </Link>
                                    </td>
                                    <td className="px-4 py-3">
                                        <p className="font-medium">{row.ticket?.ticket_number ?? '-'}</p>
                                        <p className="text-xs text-[var(--color-text-muted)]">{row.ticket?.title ?? '-'}</p>
                                    </td>
                                    <td className="px-4 py-3">L{row.level}</td>
                                    <td className="px-4 py-3">
                                        <StatusBadge tone={toneFromState(row.state)}>{row.state}</StatusBadge>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </SectionCard>
    );
}
