import { Head, usePage } from '@inertiajs/react';
import { ApprovalDecisionCard } from '@/modules/approvals/components/ApprovalDecisionCard';
import { AppShell } from '@/modules/shared/components/AppShell';
import { SectionCard } from '@/modules/shared/components/SectionCard';
import { ApprovalSummary } from '@/modules/shared/types/domain';
import { PageProps } from '@/types';

type ApprovalDetailProps = {
    approval: ApprovalSummary;
};

export default function ApprovalDecisionPage() {
    const { approval } = usePage<PageProps<ApprovalDetailProps>>().props;

    return (
        <AppShell title={`Approval APR-${approval.id}`} subtitle={approval.ticket?.title ?? 'Decision Workspace'}>
            <Head title={`Approval ${approval.id}`} />

            <div className="grid gap-6 xl:grid-cols-[minmax(0,1.2fr)_360px]">
                <ApprovalDecisionCard approval={approval} />

                <div className="space-y-6">
                    <SectionCard title="Ringkasan Ticket" description="Konteks ticket tetap terlihat saat Anda mengambil keputusan approval.">
                        <dl className="grid gap-4">
                            <div>
                                <dt className="text-xs uppercase tracking-[0.14em] text-[var(--color-text-muted)]">Ticket</dt>
                                <dd className="mt-1 text-sm font-semibold text-[var(--color-text)]">
                                    {approval.ticket?.ticket_number ?? '-'} • {approval.ticket?.title ?? '-'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs uppercase tracking-[0.14em] text-[var(--color-text-muted)]">Status</dt>
                                <dd className="mt-1 text-sm text-[var(--color-text)]">{approval.ticket?.status ?? '-'}</dd>
                            </div>
                            <div>
                                <dt className="text-xs uppercase tracking-[0.14em] text-[var(--color-text-muted)]">Priority</dt>
                                <dd className="mt-1 text-sm text-[var(--color-text)]">{approval.ticket?.priority ?? '-'}</dd>
                            </div>
                        </dl>
                    </SectionCard>

                    <SectionCard title="Decision History" description="Riwayat keputusan yang sudah pernah diambil untuk approval ini.">
                        <div className="space-y-3">
                            {approval.decisions.map((decision) => (
                                <article key={decision.id} className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] p-4 text-sm text-[var(--color-text)]">
                                    <p>
                                        L{decision.level} • {decision.decision}
                                    </p>
                                    <p className="mt-1 text-xs text-[var(--color-text-muted)]">
                                        {decision.decider?.name ?? 'System'} • {decision.decided_at ?? '-'}
                                    </p>
                                    {decision.reason ? <p className="mt-2 text-xs text-[var(--color-text-muted)]">{decision.reason}</p> : null}
                                </article>
                            ))}
                            {approval.decisions.length === 0 ? (
                                <p className="text-sm text-[var(--color-text-muted)]">Belum ada keputusan.</p>
                            ) : null}
                        </div>
                    </SectionCard>
                </div>
            </div>
        </AppShell>
    );
}
