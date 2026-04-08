import { AppShell } from '@/modules/shared/components/AppShell';
import { SlaBreachRow } from '@/modules/sla/api/slaApi';
import { Head, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

type BreachListProps = {
    breaches: SlaBreachRow[];
};

export default function SlaBreachListPage() {
    const { breaches } = usePage<PageProps<BreachListProps>>().props;

    return (
        <AppShell title="SLA Breaches" subtitle="Full breach records">
            <Head title="SLA Breaches" />

            <div className="overflow-hidden rounded-xl border border-slate-800 bg-slate-900/70">
                <table className="min-w-full divide-y divide-slate-800 text-sm">
                    <thead className="bg-slate-900/90 text-xs uppercase tracking-[0.16em] text-slate-400">
                        <tr>
                            <th className="px-4 py-3 text-left">Timeline</th>
                            <th className="px-4 py-3 text-left">Ticket</th>
                            <th className="px-4 py-3 text-left">Due</th>
                            <th className="px-4 py-3 text-left">Breached</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-800 text-slate-200">
                        {breaches.map((row) => (
                            <tr key={row.id}>
                                <td className="px-4 py-3">#{row.id}</td>
                                <td className="px-4 py-3">#{row.ticket_id}</td>
                                <td className="px-4 py-3">{row.resolution_due_at ?? '-'}</td>
                                <td className="px-4 py-3">{row.breached_resolution_at ?? '-'}</td>
                            </tr>
                        ))}
                        {breaches.length === 0 ? (
                            <tr>
                                <td className="px-4 py-8 text-center text-slate-400" colSpan={4}>
                                    Tidak ada breach.
                                </td>
                            </tr>
                        ) : null}
                    </tbody>
                </table>
            </div>
        </AppShell>
    );
}
