import { AppShell } from '@/modules/shared/components/AppShell';
import { SlaBreachWidget } from '@/modules/sla/components/SlaBreachWidget';
import { SlaKpiCards } from '@/modules/sla/components/SlaKpiCards';
import { SlaBreachRow, SlaMetrics } from '@/modules/sla/api/slaApi';
import { Head, Link, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

type DashboardProps = {
    metrics: SlaMetrics;
    breaches: SlaBreachRow[];
};

export default function SlaDashboardPage() {
    const { metrics, breaches } = usePage<PageProps<DashboardProps>>().props;

    return (
        <AppShell title="SLA Dashboard" subtitle="Timer health and breach visibility">
            <Head title="SLA Dashboard" />

            <div className="mb-4 flex items-center justify-end">
                <Link
                    href={route('sla.breaches')}
                    className="rounded-md border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-200 transition-colors duration-200 hover:border-emerald-500/60 hover:text-emerald-300"
                >
                    View All Breaches
                </Link>
            </div>

            <div className="space-y-4">
                <SlaKpiCards metrics={metrics} />
                <SlaBreachWidget breaches={breaches} />
            </div>
        </AppShell>
    );
}
