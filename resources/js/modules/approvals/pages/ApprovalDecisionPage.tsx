import { AppShell } from '@/modules/shared/components/AppShell';
import { ApprovalSummary } from '@/modules/shared/types/domain';
import { Head, useForm, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

type ApprovalDetailProps = {
    approval: ApprovalSummary;
};

export default function ApprovalDecisionPage() {
    const { approval } = usePage<PageProps<ApprovalDetailProps>>().props;

    const form = useForm({
        decision: 'approve',
        expected_version: approval.version,
        reason: '',
    });

    return (
        <AppShell title={`Approval APR-${approval.id}`} subtitle={approval.ticket?.title ?? 'Decision'}>
            <Head title={`Approval ${approval.id}`} />

            <section className="mb-5 rounded-xl border border-slate-800 bg-slate-900/70 p-5">
                <dl className="grid gap-3 md:grid-cols-2">
                    <div>
                        <dt className="text-xs uppercase tracking-[0.14em] text-slate-400">Ticket</dt>
                        <dd className="text-sm text-slate-200">{approval.ticket?.ticket_number ?? '-'}</dd>
                    </div>
                    <div>
                        <dt className="text-xs uppercase tracking-[0.14em] text-slate-400">State</dt>
                        <dd className="text-sm text-slate-200">{approval.state}</dd>
                    </div>
                    <div>
                        <dt className="text-xs uppercase tracking-[0.14em] text-slate-400">Level</dt>
                        <dd className="text-sm text-slate-200">L{approval.level}</dd>
                    </div>
                    <div>
                        <dt className="text-xs uppercase tracking-[0.14em] text-slate-400">Version</dt>
                        <dd className="text-sm text-slate-200">{approval.version}</dd>
                    </div>
                </dl>
            </section>

            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(route('approvals.decisions.store', approval.id));
                }}
                className="mb-5 space-y-3 rounded-xl border border-slate-800 bg-slate-900/70 p-5"
            >
                <label className="block text-sm text-slate-300">
                    Decision
                    <select
                        value={form.data.decision}
                        onChange={(event) => form.setData('decision', event.currentTarget.value)}
                        className="mt-1 w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                    >
                        <option value="approve">approve</option>
                        <option value="reject">reject</option>
                    </select>
                </label>

                <label className="block text-sm text-slate-300">
                    Rejection Reason
                    <textarea
                        rows={4}
                        value={form.data.reason}
                        onChange={(event) => form.setData('reason', event.currentTarget.value)}
                        className="mt-1 w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                    />
                </label>

                <button
                    type="submit"
                    disabled={form.processing}
                    className="rounded-md border border-emerald-500/70 bg-emerald-500/10 px-4 py-2 text-sm font-medium text-emerald-200 transition-colors duration-200 hover:bg-emerald-500/20 disabled:opacity-60"
                >
                    {form.processing ? 'Submitting...' : 'Submit Decision'}
                </button>
            </form>

            <section className="rounded-xl border border-slate-800 bg-slate-900/70 p-5">
                <h2 className="mb-3 text-sm font-semibold uppercase tracking-[0.14em] text-slate-300">Decision History</h2>
                <div className="space-y-2">
                    {approval.decisions.map((decision) => (
                        <article key={decision.id} className="rounded-md border border-slate-800 bg-slate-900 p-3 text-sm text-slate-200">
                            <p>
                                L{decision.level} - {decision.decision}
                            </p>
                            <p className="text-xs text-slate-400">
                                {decision.decider?.name ?? 'System'} at {decision.decided_at ?? '-'}
                            </p>
                            {decision.reason ? <p className="text-xs text-slate-300">{decision.reason}</p> : null}
                        </article>
                    ))}
                    {approval.decisions.length === 0 ? (
                        <p className="text-sm text-slate-400">Belum ada keputusan.</p>
                    ) : null}
                </div>
            </section>
        </AppShell>
    );
}
