import { SectionCard } from '@/modules/shared/components/SectionCard';
import { StatusBadge } from '@/modules/shared/components/StatusBadge';

type DashboardMetricMap = {
    open_tickets: number;
    pending_approvals: number;
    active_sla: number;
    breached_sla: number;
    assigned_assets: number;
};

type DashboardMetricGridProps = {
    metrics: DashboardMetricMap;
};

const metricMeta: Array<{
    key: keyof DashboardMetricMap;
    label: string;
    description: string;
    tone: 'neutral' | 'warning' | 'danger';
}> = [
    {
        key: 'open_tickets',
        label: 'Open ticket',
        description: 'Perlu dipantau sepanjang shift berjalan.',
        tone: 'neutral',
    },
    {
        key: 'pending_approvals',
        label: 'Approval pending',
        description: 'Menunggu keputusan agar flow ticket tidak tertahan.',
        tone: 'warning',
    },
    {
        key: 'active_sla',
        label: 'SLA aktif',
        description: 'Timer aktif atau paused yang masih berjalan.',
        tone: 'neutral',
    },
    {
        key: 'breached_sla',
        label: 'SLA breach',
        description: 'Kasus yang butuh follow-up atau eskalasi cepat.',
        tone: 'danger',
    },
    {
        key: 'assigned_assets',
        label: 'Asset terpasang',
        description: 'Inventory yang sedang dipakai user atau ticket.',
        tone: 'neutral',
    },
];

export function DashboardMetricGrid({ metrics }: DashboardMetricGridProps) {
    return (
        <SectionCard
            title="Ringkasan Operasional"
            description="Signal utama yang perlu dibaca cepat sebelum masuk ke detail pekerjaan."
        >
            <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-5">
                {metricMeta.map((metric) => (
                    <article
                        key={metric.key}
                        className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] p-4"
                    >
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <p className="text-sm font-medium text-[var(--color-text)]">{metric.label}</p>
                                <p className="mt-1 text-xs leading-5 text-[var(--color-text-muted)]">{metric.description}</p>
                            </div>
                            <StatusBadge tone={metric.tone}>{metrics[metric.key]}</StatusBadge>
                        </div>
                        <p className="mt-6 text-3xl font-semibold tracking-tight text-[var(--color-text)]">
                            {metrics[metric.key]}
                        </p>
                    </article>
                ))}
            </div>
        </SectionCard>
    );
}
