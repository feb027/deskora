import { AppShell } from '@/modules/shared/components/AppShell';
import { AssetAssignmentHistory, AssetSummary } from '@/modules/shared/types/domain';
import { summarizeHistoryRow } from '@/modules/assets/api/assetsApi';
import { Head, Link, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

type AssetDetailProps = {
    asset: AssetSummary;
    history: AssetAssignmentHistory[];
};

export default function AssetDetailPage() {
    const { asset, history } = usePage<PageProps<AssetDetailProps>>().props;

    return (
        <AppShell title={`Asset ${asset.asset_tag}`} subtitle={asset.name}>
            <Head title={`Asset ${asset.asset_tag}`} />

            <div className="mb-4 flex justify-end">
                <Link
                    href={route('assets.assignment', asset.id)}
                    className="rounded-md border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-200 transition-colors duration-200 hover:border-emerald-500/60 hover:text-emerald-300"
                >
                    Manage Assignment
                </Link>
            </div>

            <section className="mb-5 grid gap-4 rounded-xl border border-slate-800 bg-slate-900/70 p-5 md:grid-cols-2">
                <div>
                    <p className="text-xs uppercase tracking-[0.14em] text-slate-400">Category</p>
                    <p className="text-sm text-slate-200">{asset.category}</p>
                </div>
                <div>
                    <p className="text-xs uppercase tracking-[0.14em] text-slate-400">Status</p>
                    <p className="text-sm text-slate-200">{asset.status}</p>
                </div>
                <div>
                    <p className="text-xs uppercase tracking-[0.14em] text-slate-400">Serial</p>
                    <p className="text-sm text-slate-200">{asset.serial_number ?? '-'}</p>
                </div>
                <div>
                    <p className="text-xs uppercase tracking-[0.14em] text-slate-400">Purchase Date</p>
                    <p className="text-sm text-slate-200">{asset.purchase_date ?? '-'}</p>
                </div>
            </section>

            <section className="rounded-xl border border-slate-800 bg-slate-900/70 p-5">
                <h2 className="mb-3 text-sm font-semibold uppercase tracking-[0.14em] text-slate-300">Assignment History</h2>
                <div className="space-y-2">
                    {history.map((row) => (
                        <article key={row.id} className="rounded-md border border-slate-800 bg-slate-900 p-3 text-sm text-slate-200">
                            <p>{summarizeHistoryRow(row)}</p>
                            <p className="text-xs text-slate-400">
                                Assigned: {row.assigned_at ?? '-'} | Released: {row.released_at ?? '-'}
                            </p>
                        </article>
                    ))}
                    {history.length === 0 ? <p className="text-sm text-slate-400">No assignment history.</p> : null}
                </div>
            </section>
        </AppShell>
    );
}
