import { Link } from '@inertiajs/react';
import { EmptyState } from '@/modules/shared/components/EmptyState';
import { StatusBadge } from '@/modules/shared/components/StatusBadge';
import { AssetSummary } from '@/modules/shared/types/domain';
import { summarizeActiveAssignment } from '@/modules/assets/api/assetsApi';

export function AssetInventoryTable({ assets }: { assets: AssetSummary[] }) {
    if (assets.length === 0) {
        return (
            <EmptyState
                title="Belum ada asset"
                description="Inventory baru akan muncul di sini setelah asset dibuat."
            />
        );
    }

    return (
        <div className="overflow-hidden rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] shadow-[var(--shadow-card)]">
            <table className="min-w-full divide-y divide-[var(--color-border)] text-sm">
                <thead className="bg-[var(--color-surface-elevated)] text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">
                    <tr>
                        <th className="px-4 py-3 text-left">Tag</th>
                        <th className="px-4 py-3 text-left">Nama</th>
                        <th className="px-4 py-3 text-left">Kategori</th>
                        <th className="px-4 py-3 text-left">Status</th>
                        <th className="px-4 py-3 text-left">Assignment</th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-[var(--color-border)] text-[var(--color-text)]">
                    {assets.map((asset) => (
                        <tr key={asset.id} className="transition-colors duration-200 hover:bg-[var(--color-surface-elevated)]">
                            <td className="px-4 py-3">
                                <Link href={route('assets.show', asset.id)} className="font-semibold text-[var(--color-accent)] hover:underline">
                                    {asset.asset_tag}
                                </Link>
                            </td>
                            <td className="px-4 py-3">{asset.name}</td>
                            <td className="px-4 py-3">{asset.category}</td>
                            <td className="px-4 py-3">
                                <StatusBadge>{asset.status}</StatusBadge>
                            </td>
                            <td className="px-4 py-3">
                                {asset.active_assignment ? summarizeActiveAssignment(asset) : 'Belum diassign'}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
