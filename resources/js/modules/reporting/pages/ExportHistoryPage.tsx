import { Head, usePage } from '@inertiajs/react';
import { AppShell } from '@/modules/shared/components/AppShell';
import { PageHeader } from '@/modules/shared/components/PageHeader';
import { ExportHistoryTable } from '@/modules/reporting/components/ExportHistoryTable';
import { ExportStatusBanner } from '@/modules/reporting/components/ExportStatusBanner';
import { ExportJobSummary } from '@/modules/shared/types/domain';
import { PageProps } from '@/types';

type ExportHistoryProps = {
    jobs: ExportJobSummary[];
};

export default function ExportHistoryPage() {
    const { jobs } = usePage<PageProps<ExportHistoryProps>>().props;

    return (
        <AppShell title="Riwayat Export" subtitle="Pantau status job export tanpa kehilangan konteks proses yang sedang berjalan.">
            <Head title="Export History" />

            <PageHeader
                eyebrow="Reporting"
                title="Status dan daftar job"
                description="Lihat job export yang masih berjalan, gagal, atau sudah siap diunduh."
                primaryAction={{ label: 'Buat Export Baru', href: route('reports.exports.request-page') }}
            />
            <div className="space-y-6">
                <ExportStatusBanner jobs={jobs} />
                <ExportHistoryTable jobs={jobs} />
            </div>
        </AppShell>
    );
}
