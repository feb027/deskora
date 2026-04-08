import { AppShell } from '@/modules/shared/components/AppShell';
import { ExportJobSummary } from '@/modules/shared/types/domain';
import { Head, Link, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

type ExportHistoryProps = {
    jobs: ExportJobSummary[];
};

export default function ExportHistoryPage() {
    const { jobs } = usePage<PageProps<ExportHistoryProps>>().props;

    return (
        <AppShell title="Export History" subtitle="Track async PDF/Excel jobs">
            <Head title="Export History" />

            <div className="mb-4 flex justify-end">
                <Link
                    href={route('reports.exports.request-page')}
                    className="rounded-md border border-emerald-500/70 bg-emerald-500/10 px-3 py-2 text-sm text-emerald-200 transition-colors duration-200 hover:bg-emerald-500/20"
                >
                    New Export
                </Link>
            </div>

            <div className="overflow-hidden rounded-xl border border-slate-800 bg-slate-900/70">
                <table className="min-w-full divide-y divide-slate-800 text-sm">
                    <thead className="bg-slate-900/90 text-xs uppercase tracking-[0.16em] text-slate-400">
                        <tr>
                            <th className="px-4 py-3 text-left">Job</th>
                            <th className="px-4 py-3 text-left">Type</th>
                            <th className="px-4 py-3 text-left">Format</th>
                            <th className="px-4 py-3 text-left">Status</th>
                            <th className="px-4 py-3 text-left">Action</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-800 text-slate-200">
                        {jobs.map((job) => (
                            <tr key={job.id}>
                                <td className="px-4 py-3">#{job.id}</td>
                                <td className="px-4 py-3">{job.export_type}</td>
                                <td className="px-4 py-3">{job.format}</td>
                                <td className="px-4 py-3">{job.status}</td>
                                <td className="px-4 py-3">
                                    <Link
                                        href={route('reports.exports.download-page', job.id)}
                                        className="cursor-pointer text-emerald-300 hover:text-emerald-200"
                                    >
                                        Open
                                    </Link>
                                </td>
                            </tr>
                        ))}
                        {jobs.length === 0 ? (
                            <tr>
                                <td colSpan={5} className="px-4 py-8 text-center text-slate-400">
                                    Belum ada export job.
                                </td>
                            </tr>
                        ) : null}
                    </tbody>
                </table>
            </div>
        </AppShell>
    );
}
