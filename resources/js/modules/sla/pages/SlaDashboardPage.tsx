import { AppShell } from '@/modules/shared/components/AppShell';
import { PageHeader } from '@/modules/shared/components/PageHeader';
import { SlaBreachWidget } from '@/modules/sla/components/SlaBreachWidget';
import { SlaKpiCards } from '@/modules/sla/components/SlaKpiCards';
import { SlaOverviewHero } from '@/modules/sla/components/SlaOverviewHero';
import { SlaBreachRow, SlaMetrics } from '@/modules/sla/api/slaApi';
import { Head, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

type DashboardProps = {
    metrics: SlaMetrics;
    breaches: SlaBreachRow[];
};

export default function SlaDashboardPage() {
    const { metrics, breaches } = usePage<PageProps<DashboardProps>>().props;

    return (
        <AppShell title="SLA" subtitle="Pantau kesehatan timer dan potensi breach sebelum berdampak lebih luas.">
            <Head title="SLA Dashboard" />

            <PageHeader
                eyebrow="SLA Workspace"
                title="Monitoring SLA"
                description="Gunakan halaman ini untuk membaca health timer, melihat breach terbaru, dan masuk ke daftar triage penuh."
                primaryAction={{ label: 'Lihat Semua Breach', href: route('sla.breaches') }}
            />

            <div className="space-y-6">
                <SlaOverviewHero metrics={metrics} />
                <div className="grid gap-6 xl:grid-cols-[minmax(0,1.1fr)_minmax(320px,0.9fr)]">
                    <SlaKpiCards metrics={metrics} />
                    <SlaBreachWidget breaches={breaches} />
                </div>
            </div>
        </AppShell>
    );
}
