import { AppShell } from '@/modules/shared/components/AppShell';
import { ApprovalSummary } from '@/modules/shared/types/domain';
import { sortPendingApprovals } from '@/modules/approvals/api/approvalsApi';
import { Head, Link, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

type PendingProps = {
    approvals: ApprovalSummary[];
};

export default function PendingApprovalsPage() {
    const { approvals } = usePage<PageProps<PendingProps>>().props;
    const rows = sortPendingApprovals(approvals);

    return (
        <AppShell title="Pending Approvals" subtitle="Two-level approval queue">
            <Head title="Pending Approvals" />

            <div className="overflow-hidden rounded-xl border border-slate-800 bg-slate-900/70">
                <table className="min-w-full divide-y divide-slate-800 text-sm">
                    <thead className="bg-slate-900/90 text-xs uppercase tracking-[0.16em] text-slate-400">
                        <tr>
                            <th className="px-4 py-3 text-left">Approval</th>
                            <th className="px-4 py-3 text-left">Ticket</th>
                            <th className="px-4 py-3 text-left">Level</th>
                            <th className="px-4 py-3 text-left">State</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-800 text-slate-200">
                        {rows.map((row) => (
                            <tr key={row.id} className="transition-colors duration-200 hover:bg-slate-800/50">
                                <td className="px-4 py-3">
                                    <Link
                                        href={route('approvals.show', row.id)}
                                        className="cursor-pointer text-emerald-300 hover:text-emerald-200"
                                    >
                                        APR-{row.id}
                                    </Link>
                                </td>
                                <td className="px-4 py-3">
                                    <p>{row.ticket?.ticket_number ?? '-'}</p>
                                    <p className="text-xs text-slate-400">{row.ticket?.title ?? '-'}</p>
                                </td>
                                <td className="px-4 py-3">L{row.level}</td>
                                <td className="px-4 py-3">{row.state}</td>
                            </tr>
                        ))}
                        {rows.length === 0 ? (
                            <tr>
                                <td colSpan={4} className="px-4 py-8 text-center text-slate-400">
                                    Tidak ada approval pending.
                                </td>
                            </tr>
                        ) : null}
                    </tbody>
                </table>
            </div>
        </AppShell>
    );
}
