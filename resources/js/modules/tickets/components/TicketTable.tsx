import { Link } from '@inertiajs/react';
import { StatusBadge } from '@/modules/shared/components/StatusBadge';
import { TicketSummary } from '@/modules/shared/types/domain';
import { TicketEmptyState } from '@/modules/tickets/components/TicketEmptyState';

type TicketTableProps = {
    rows: TicketSummary[];
};

export function TicketTable({ rows }: TicketTableProps) {
    if (rows.length === 0) {
        return <TicketEmptyState />;
    }

    return (
        <div className="overflow-hidden rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] shadow-[var(--shadow-card)]">
            <table className="min-w-full divide-y divide-[var(--color-border)] text-sm">
                <thead className="bg-[var(--color-surface-elevated)] text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">
                    <tr>
                        <th className="px-4 py-3 text-left">Ticket</th>
                        <th className="px-4 py-3 text-left">Type</th>
                        <th className="px-4 py-3 text-left">Priority</th>
                        <th className="px-4 py-3 text-left">Status</th>
                        <th className="px-4 py-3 text-left">Assignee</th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-[var(--color-border)] text-[var(--color-text)]">
                    {rows.map((row) => (
                        <tr key={row.id} className="transition-colors duration-200 hover:bg-[var(--color-surface-elevated)]">
                            <td className="px-4 py-3">
                                <Link
                                    href={route('tickets.show', row.id)}
                                    className="cursor-pointer font-medium text-[var(--color-accent)] hover:underline"
                                >
                                    {row.ticket_number}
                                </Link>
                                <p className="text-xs text-[var(--color-text-muted)]">{row.title}</p>
                            </td>
                            <td className="px-4 py-3">{row.ticket_type}</td>
                            <td className="px-4 py-3">{row.priority}</td>
                            <td className="px-4 py-3">
                                <StatusBadge>{row.status}</StatusBadge>
                            </td>
                            <td className="px-4 py-3">{row.assignee?.name ?? '-'}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
