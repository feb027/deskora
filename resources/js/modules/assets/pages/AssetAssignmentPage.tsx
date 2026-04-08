import { AppShell } from '@/modules/shared/components/AppShell';
import { AssetActionPanel } from '@/modules/assets/components/AssetActionPanel';
import { AssetSummaryPanel } from '@/modules/assets/components/AssetSummaryPanel';
import { SectionCard } from '@/modules/shared/components/SectionCard';
import { AssetAssignmentHistory, AssetSummary } from '@/modules/shared/types/domain';
import { Head, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

type AssignmentPageProps = {
    asset: AssetSummary;
    history: AssetAssignmentHistory[];
};

export default function AssetAssignmentPage() {
    const { asset, history } = usePage<PageProps<AssignmentPageProps>>().props;
    const pageErrors = ((usePage<PageProps<AssignmentPageProps>>().props as PageProps<AssignmentPageProps> & { errors?: Record<string, string> }).errors) ?? {};

    return (
        <AppShell title={`Assignment ${asset.asset_tag}`} subtitle="Kelola assignment user, ticket, dan status asset dari satu workspace.">
            <Head title={`Assignment ${asset.asset_tag}`} />

            <div className="grid gap-6 xl:grid-cols-[minmax(0,1.2fr)_360px]">
                <AssetSummaryPanel asset={asset} />
                <AssetActionPanel asset={asset} errors={pageErrors} />
            </div>

            <SectionCard title="Riwayat Assignment" description="Riwayat perubahan assignment untuk asset ini.">
                <div className="space-y-2 text-sm text-[var(--color-text)]">
                    {history.map((row) => (
                        <article key={row.id} className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] p-4">
                            <p>
                                User: {row.assigned_to_user?.name ?? '-'} | Ticket: {row.assigned_to_ticket?.ticket_number ?? '-'}
                            </p>
                            <p className="text-xs text-[var(--color-text-muted)]">
                                Assigned: {row.assigned_at ?? '-'} | Released: {row.released_at ?? '-'}
                            </p>
                        </article>
                    ))}
                    {history.length === 0 ? <p className="text-[var(--color-text-muted)]">No history.</p> : null}
                </div>
            </SectionCard>
        </AppShell>
    );
}
