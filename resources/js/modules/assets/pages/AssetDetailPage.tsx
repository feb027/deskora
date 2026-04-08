import { AppShell } from '@/modules/shared/components/AppShell';
import { AssetSummaryPanel } from '@/modules/assets/components/AssetSummaryPanel';
import { SectionCard } from '@/modules/shared/components/SectionCard';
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
                    className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-2 text-sm font-medium text-[var(--color-text)] transition-colors duration-200 hover:border-[var(--color-accent)] hover:text-[var(--color-accent)]"
                >
                    Manage Assignment
                </Link>
            </div>

            <div className="space-y-6">
                <AssetSummaryPanel asset={asset} />
                <SectionCard title="Riwayat Assignment" description="Lihat perpindahan user atau ticket yang pernah menggunakan asset ini.">
                <div className="space-y-2">
                    {history.map((row) => (
                        <article key={row.id} className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] p-4 text-sm text-[var(--color-text)]">
                            <p>{summarizeHistoryRow(row)}</p>
                            <p className="text-xs text-[var(--color-text-muted)]">
                                Assigned: {row.assigned_at ?? '-'} | Released: {row.released_at ?? '-'}
                            </p>
                        </article>
                    ))}
                    {history.length === 0 ? <p className="text-sm text-[var(--color-text-muted)]">No assignment history.</p> : null}
                </div>
                </SectionCard>
            </div>
        </AppShell>
    );
}
