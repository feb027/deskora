import { AppShell } from '@/modules/shared/components/AppShell';
import { PageHeader } from '@/modules/shared/components/PageHeader';
import { AssetSummary } from '@/modules/shared/types/domain';
import { AssetInventoryTable } from '@/modules/assets/components/AssetInventoryTable';
import { Head, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

type AssetListProps = {
    assets: AssetSummary[];
    filters?: {
        status?: string | null;
        category?: string | null;
        search?: string | null;
    };
};

export default function AssetListPage() {
    const { assets } = usePage<PageProps<AssetListProps>>().props;

    return (
        <AppShell title="Assets" subtitle="Lihat inventory dan status asset tanpa bercampur dengan form pembuatan.">
            <Head title="Assets" />

            <PageHeader
                eyebrow="Inventaris"
                title="Inventory asset"
                description="Pantau status inventory, assignment aktif, dan buka detail asset tanpa terdistraksi form create."
                primaryAction={{ label: 'Buat Asset', href: route('assets.create') }}
            />
            <AssetInventoryTable assets={assets} />
        </AppShell>
    );
}
