import { TicketSummary } from '@/modules/shared/types/domain';
import { Link } from '@inertiajs/react';

type TicketTableProps = {
    rows: TicketSummary[];
};

export function TicketTable({ rows }: TicketTableProps) {
    if (rows.length === 0) {
        return (
            <div className="rounded-xl border border-slate-800 bg-slate-900/70 p-6 text-sm text-slate-400">
                Belum ada tiket.
            </div>
        );
    }

    return (
        <div className="overflow-hidden rounded-xl border border-slate-800 bg-slate-900/70">
            <table className="min-w-full divide-y divide-slate-800 text-sm">
                <thead className="bg-slate-900/90 text-xs uppercase tracking-[0.16em] text-slate-400">
                    <tr>
                        <th className="px-4 py-3 text-left">Ticket</th>
                        <th className="px-4 py-3 text-left">Type</th>
                        <th className="px-4 py-3 text-left">Priority</th>
                        <th className="px-4 py-3 text-left">Status</th>
                        <th className="px-4 py-3 text-left">Assignee</th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-slate-800 text-slate-200">
                    {rows.map((row) => (
                        <tr key={row.id} className="transition-colors duration-200 hover:bg-slate-800/50">
                            <td className="px-4 py-3">
                                <Link
                                    href={route('tickets.show', row.id)}
                                    className="cursor-pointer font-medium text-emerald-300 hover:text-emerald-200"
                                >
                                    {row.ticket_number}
                                </Link>
                                <p className="text-xs text-slate-400">{row.title}</p>
                            </td>
                            <td className="px-4 py-3">{row.ticket_type}</td>
                            <td className="px-4 py-3">{row.priority}</td>
                            <td className="px-4 py-3">
                                <span className="rounded-full border border-slate-700 px-2 py-1 text-xs text-slate-300">
                                    {row.status}
                                </span>
                            </td>
                            <td className="px-4 py-3">{row.assignee?.name ?? '-'}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
