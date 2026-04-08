import { Link } from '@inertiajs/react';
import { EmptyState } from '@/modules/shared/components/EmptyState';
import { SectionCard } from '@/modules/shared/components/SectionCard';
import { SlaBreachRow } from '@/modules/sla/api/slaApi';

export function SlaBreachTable({ breaches }: { breaches: SlaBreachRow[] }) {
    return (
        <SectionCard
            title="Tabel triage"
            description="Gunakan daftar ini untuk triage kasus yang sudah melewati due time."
        >
            {breaches.length === 0 ? (
                <EmptyState
                    title="Tidak ada breach"
                    description="Ketika timeline SLA melewati due time, daftar breach akan muncul di sini."
                />
            ) : (
                <div className="overflow-hidden rounded-2xl border border-[var(--color-border)]">
                    <table className="min-w-full divide-y divide-[var(--color-border)] text-sm">
                        <thead className="bg-[var(--color-surface-elevated)] text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">
                            <tr>
                                <th className="px-4 py-3 text-left">Timeline</th>
                                <th className="px-4 py-3 text-left">Ticket</th>
                                <th className="px-4 py-3 text-left">Due</th>
                                <th className="px-4 py-3 text-left">Breached</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[var(--color-border)] text-[var(--color-text)]">
                            {breaches.map((row) => (
                                <tr key={row.id} className="bg-[var(--color-surface)] transition-colors duration-200 hover:bg-[var(--color-surface-elevated)]">
                                    <td className="px-4 py-3">#{row.id}</td>
                                    <td className="px-4 py-3">
                                        <Link href={route('tickets.show', row.ticket_id)} className="font-semibold text-[var(--color-accent)] hover:underline">
                                            Ticket #{row.ticket_id}
                                        </Link>
                                    </td>
                                    <td className="px-4 py-3">{row.resolution_due_at ?? '-'}</td>
                                    <td className="px-4 py-3">{row.breached_resolution_at ?? '-'}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </SectionCard>
    );
}
