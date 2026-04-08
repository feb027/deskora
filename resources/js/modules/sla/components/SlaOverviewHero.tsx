import { SectionCard } from '@/modules/shared/components/SectionCard';
import { SlaMetrics } from '@/modules/sla/api/slaApi';

export function SlaOverviewHero({ metrics }: { metrics: SlaMetrics }) {
    const totalTracked = metrics.active + metrics.paused + metrics.breached + metrics.completed;

    return (
        <SectionCard
            title="Kesehatan SLA"
            description="Lihat kesehatan timer SLA secara cepat sebelum masuk ke daftar breach dan tindakan lanjutan."
        >
            <div className="grid gap-4 md:grid-cols-[minmax(0,1fr)_220px]">
                <div>
                    <p className="text-sm leading-6 text-[var(--color-text-muted)]">
                        Saat ini ada {totalTracked} timeline SLA yang sedang dipantau, termasuk kasus aktif, paused, breach, dan yang sudah selesai.
                    </p>
                    <div className="mt-4 flex flex-wrap gap-4 text-sm">
                        <div>
                            <p className="text-xs uppercase tracking-[0.14em] text-[var(--color-text-muted)]">Fokus utama</p>
                            <p className="mt-1 font-semibold text-[var(--color-text)]">Kasus aktif + breach</p>
                        </div>
                        <div>
                            <p className="text-xs uppercase tracking-[0.14em] text-[var(--color-text-muted)]">Butuh perhatian</p>
                            <p className="mt-1 font-semibold text-[var(--color-text)]">
                                {metrics.breached > 0 ? `${metrics.breached} breach terbuka` : 'Belum ada breach baru'}
                            </p>
                        </div>
                    </div>
                </div>

                <div className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] p-4">
                    <p className="text-xs uppercase tracking-[0.14em] text-[var(--color-text-muted)]">Snapshot saat ini</p>
                    <p className="mt-3 text-3xl font-semibold text-[var(--color-text)]">{totalTracked}</p>
                    <p className="mt-1 text-sm text-[var(--color-text-muted)]">timeline SLA tercatat di workspace</p>
                </div>
            </div>
        </SectionCard>
    );
}
