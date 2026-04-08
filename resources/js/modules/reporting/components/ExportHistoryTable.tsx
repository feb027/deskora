import { Link } from '@inertiajs/react';
import { EmptyState } from '@/modules/shared/components/EmptyState';
import { StatusBadge } from '@/modules/shared/components/StatusBadge';
import { ExportJobSummary } from '@/modules/shared/types/domain';

function toneFromStatus(status: string): 'neutral' | 'warning' | 'danger' | 'success' {
    if (status === 'failed') {
        return 'danger';
    }

    if (status === 'completed') {
        return 'success';
    }

    if (status === 'queued' || status === 'processing') {
        return 'warning';
    }

    return 'neutral';
}

export function ExportHistoryTable({ jobs }: { jobs: ExportJobSummary[] }) {
    if (jobs.length === 0) {
        return (
            <EmptyState
                title="Belum ada export job"
                description="Buat export baru untuk mulai mengisi riwayat job di halaman ini."
            />
        );
    }

    return (
        <div className="overflow-hidden rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] shadow-[var(--shadow-card)]">
            <table className="min-w-full divide-y divide-[var(--color-border)] text-sm">
                <thead className="bg-[var(--color-surface-elevated)] text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">
                    <tr>
                        <th className="px-4 py-3 text-left">Job</th>
                        <th className="px-4 py-3 text-left">Jenis</th>
                        <th className="px-4 py-3 text-left">Format</th>
                        <th className="px-4 py-3 text-left">Status</th>
                        <th className="px-4 py-3 text-left">Action</th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-[var(--color-border)] text-[var(--color-text)]">
                    {jobs.map((job) => (
                        <tr key={job.id} className="transition-colors duration-200 hover:bg-[var(--color-surface-elevated)]">
                            <td className="px-4 py-3">#{job.id}</td>
                            <td className="px-4 py-3">{job.export_type}</td>
                            <td className="px-4 py-3">{job.format}</td>
                            <td className="px-4 py-3">
                                <StatusBadge tone={toneFromStatus(job.status)}>{job.status}</StatusBadge>
                            </td>
                            <td className="px-4 py-3">
                                <Link href={route('reports.exports.download-page', job.id)} className="font-semibold text-[var(--color-accent)] hover:underline">
                                    Buka
                                </Link>
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
