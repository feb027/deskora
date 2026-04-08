import { TicketActivity } from '@/modules/shared/types/domain';

type TicketTimelineProps = {
    activities: TicketActivity[];
};

export function TicketTimeline({ activities }: TicketTimelineProps) {
    return (
        <section className="rounded-xl border border-slate-800 bg-slate-900/70 p-5">
            <h2 className="mb-4 text-sm font-semibold uppercase tracking-[0.14em] text-slate-300">Timeline</h2>
            <div className="space-y-3">
                {activities.length === 0 ? (
                    <p className="text-sm text-slate-400">Belum ada aktivitas.</p>
                ) : null}
                {activities.map((activity) => (
                    <article key={activity.id} className="rounded-lg border border-slate-800 bg-slate-900 p-3">
                        <div className="mb-2 flex items-center justify-between gap-2 text-xs text-slate-400">
                            <span>{activity.activity_type}</span>
                            <span>{activity.created_at ?? '-'}</span>
                        </div>
                        <p className="text-sm text-slate-200">{activity.actor?.name ?? 'System'}</p>
                        <pre className="mt-2 overflow-x-auto rounded-md bg-slate-950/80 p-2 text-xs text-slate-300">
                            {JSON.stringify(activity.payload ?? {}, null, 2)}
                        </pre>
                    </article>
                ))}
            </div>
        </section>
    );
}
