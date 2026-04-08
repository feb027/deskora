import { AppShell } from '@/modules/shared/components/AppShell';
import { PageHeader } from '@/modules/shared/components/PageHeader';
import { SlaBreachRow } from '@/modules/sla/api/slaApi';
import { SlaBreachTable } from '@/modules/sla/components/SlaBreachTable';
import { Head, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

type BreachListProps = {
    breaches: SlaBreachRow[];
};

export default function SlaBreachListPage() {
    const { breaches } = usePage<PageProps<BreachListProps>>().props;

    return (
        <AppShell title="Daftar Breach" subtitle="Gunakan daftar ini untuk fokus ke kasus SLA yang sudah melewati batas waktu.">
            <Head title="SLA Breaches" />

            <PageHeader
                eyebrow="SLA Workspace"
                title="Triage breach"
                description={`Ada ${breaches.length} timeline breach yang bisa diprioritaskan dari halaman ini.`}
            />
            <SlaBreachTable breaches={breaches} />
        </AppShell>
    );
}
