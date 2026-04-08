import { SectionCard } from '@/modules/shared/components/SectionCard';
import { StatusBadge } from '@/modules/shared/components/StatusBadge';
import { AssetSummary } from '@/modules/shared/types/domain';
import { summarizeActiveAssignment } from '@/modules/assets/api/assetsApi';

export function AssetSummaryPanel({ asset }: { asset: AssetSummary }) {
    return (
        <SectionCard
            title="Ringkasan Asset"
            description="Informasi inti asset untuk membaca status inventaris dan assignment yang sedang aktif."
        >
            <div className="flex flex-wrap gap-2">
                <StatusBadge>{asset.status}</StatusBadge>
                <StatusBadge>{asset.category}</StatusBadge>
            </div>

            <div className="mt-5 grid gap-4 md:grid-cols-2">
                <div>
                    <p className="text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">Asset Tag</p>
                    <p className="mt-1 text-sm font-semibold text-[var(--color-text)]">{asset.asset_tag}</p>
                </div>
                <div>
                    <p className="text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">Nama Asset</p>
                    <p className="mt-1 text-sm text-[var(--color-text)]">{asset.name}</p>
                </div>
                <div>
                    <p className="text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">Serial Number</p>
                    <p className="mt-1 text-sm text-[var(--color-text)]">{asset.serial_number ?? '-'}</p>
                </div>
                <div>
                    <p className="text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">Assignment aktif</p>
                    <p className="mt-1 text-sm text-[var(--color-text)]">
                        {asset.active_assignment ? summarizeActiveAssignment(asset) : 'Belum diassign'}
                    </p>
                </div>
                <div>
                    <p className="text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">Tanggal beli</p>
                    <p className="mt-1 text-sm text-[var(--color-text)]">{asset.purchase_date ?? '-'}</p>
                </div>
                <div>
                    <p className="text-xs uppercase tracking-[0.16em] text-[var(--color-text-muted)]">Garansi sampai</p>
                    <p className="mt-1 text-sm text-[var(--color-text)]">{asset.warranty_until ?? '-'}</p>
                </div>
            </div>
        </SectionCard>
    );
}
