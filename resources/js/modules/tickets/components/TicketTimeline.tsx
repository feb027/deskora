import { SectionCard } from '@/modules/shared/components/SectionCard';
import { TicketActivity } from '@/modules/shared/types/domain';

type TicketTimelineProps = {
    activities: TicketActivity[];
};

export function TicketTimeline({ activities }: TicketTimelineProps) {
    return (
        <SectionCard title="Timeline" description="Riwayat aktivitas ticket untuk melihat apa yang sudah berubah dan oleh siapa.">
            <div className="space-y-3">
                {activities.length === 0 ? (
                    <p className="text-sm text-[var(--color-text-muted)]">Belum ada aktivitas.</p>
                ) : null}
                {activities.map((activity) => (
                    <article key={activity.id} className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] p-4">
                        <div className="mb-2 flex items-center justify-between gap-2 text-xs text-[var(--color-text-muted)]">
                            <span>{activity.activity_type}</span>
                            <span>{activity.created_at ?? '-'}</span>
                        </div>
                        <p className="text-sm font-medium text-[var(--color-text)]">{activity.actor?.name ?? 'System'}</p>
                        <pre className="mt-2 overflow-x-auto rounded-xl bg-[var(--color-surface)] p-3 text-xs text-[var(--color-text-muted)]">
                            {JSON.stringify(activity.payload ?? {}, null, 2)}
                        </pre>
                    </article>
                ))}
            </div>
        </SectionCard>
    );
}
