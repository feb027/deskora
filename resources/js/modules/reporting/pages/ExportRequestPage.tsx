import { Head, usePage } from '@inertiajs/react';
import { AppShell } from '@/modules/shared/components/AppShell';
import { PageHeader } from '@/modules/shared/components/PageHeader';
import { ExportRequestForm } from '@/modules/reporting/components/ExportRequestForm';
import { PageProps } from '@/types';

type ExportRequestProps = {
    allowed_export_types: string[];
    allowed_formats: string[];
};

export default function ExportRequestPage() {
    const { allowed_export_types, allowed_formats } = usePage<PageProps<ExportRequestProps>>().props;

    return (
        <AppShell title="Buat Export" subtitle="Susun export yang dibutuhkan lalu pantau prosesnya secara asinkron.">
            <Head title="Request Export" />

            <PageHeader
                eyebrow="Reporting"
                title="Form parameter export"
                description="Pilih dataset, format, dan rentang data yang dibutuhkan. Job export akan berjalan di background."
            />
            <ExportRequestForm
                allowedExportTypes={allowed_export_types}
                allowedFormats={allowed_formats}
                helperText="Pilih rentang data dan format export yang dibutuhkan."
            />
        </AppShell>
    );
}
