import { AppShell } from '@/modules/shared/components/AppShell';
import { TicketActivity, TicketSummary } from '@/modules/shared/types/domain';
import { TicketTimeline } from '@/modules/tickets/components/TicketTimeline';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

const TARGET_BY_STATUS: Record<string, string[]> = {
    new: ['triaged'],
    triaged: ['in_progress'],
    in_progress: ['waiting_user', 'waiting_vendor', 'resolved'],
    waiting_user: ['in_progress'],
    waiting_vendor: ['in_progress'],
    resolved: ['closed'],
    closed: ['reopened'],
    reopened: ['triaged'],
    rejected: ['triaged'],
    approval_l1: [],
    approval_l2: [],
};

type TicketDetailProps = {
    ticket: TicketSummary;
    activities: TicketActivity[];
};

export default function TicketDetailPage() {
    const { ticket, activities } = usePage<PageProps<TicketDetailProps>>().props;
    const targets = TARGET_BY_STATUS[ticket.status] ?? [];

    const transition = useForm({
        to_status: targets[0] ?? ticket.status,
        expected_status: ticket.status,
        reason: '',
        requester_response: '',
        vendor_update: '',
        resolution_summary: '',
        reopen_reason: '',
        correction_note: '',
    });

    const needsReason =
        transition.data.to_status === 'waiting_user' ||
        transition.data.to_status === 'waiting_vendor';
    const needsRequesterResponse =
        ticket.status === 'waiting_user' && transition.data.to_status === 'in_progress';
    const needsVendorUpdate =
        ticket.status === 'waiting_vendor' && transition.data.to_status === 'in_progress';
    const needsResolutionSummary = transition.data.to_status === 'resolved';
    const needsReopenReason = transition.data.to_status === 'reopened';
    const needsCorrectionNote =
        ticket.status === 'rejected' && transition.data.to_status === 'triaged';

    return (
        <AppShell title={ticket.ticket_number} subtitle={ticket.title}>
            <Head title={ticket.ticket_number} />

            <section className="mb-5 grid gap-4 rounded-xl border border-slate-800 bg-slate-900/70 p-5 md:grid-cols-2">
                <div>
                    <p className="text-xs uppercase tracking-[0.14em] text-slate-400">Ticket</p>
                    <p className="text-sm text-slate-200">{ticket.ticket_type}</p>
                </div>
                <div>
                    <p className="text-xs uppercase tracking-[0.14em] text-slate-400">Priority</p>
                    <p className="text-sm text-slate-200">{ticket.priority}</p>
                </div>
                <div>
                    <p className="text-xs uppercase tracking-[0.14em] text-slate-400">Status</p>
                    <p className="text-sm text-slate-200">{ticket.status}</p>
                </div>
                <div>
                    <p className="text-xs uppercase tracking-[0.14em] text-slate-400">Assignee</p>
                    <p className="text-sm text-slate-200">{ticket.assignee?.name ?? '-'}</p>
                </div>
            </section>

            <div className="mb-5 flex items-center gap-2">
                <Link
                    href={route('tickets.edit', ticket.id)}
                    className="rounded-md border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-200 transition-colors duration-200 hover:border-emerald-500/60 hover:text-emerald-300"
                >
                    Edit Ticket
                </Link>
            </div>

            <section className="mb-5 rounded-xl border border-slate-800 bg-slate-900/70 p-5">
                <h2 className="mb-4 text-sm font-semibold uppercase tracking-[0.14em] text-slate-300">Transition</h2>
                {targets.length === 0 ? (
                    <p className="text-sm text-slate-400">No transition available from current state.</p>
                ) : (
                    <form
                        className="space-y-3"
                        onSubmit={(event) => {
                            event.preventDefault();
                            transition.post(route('tickets.transitions.store', ticket.id));
                        }}
                    >
                        <select
                            value={transition.data.to_status}
                            onChange={(event) => transition.setData('to_status', event.currentTarget.value)}
                            className="w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                        >
                            {targets.map((target) => (
                                <option key={target} value={target}>
                                    {target}
                                </option>
                            ))}
                        </select>

                        {needsReason ? (
                            <textarea
                                value={transition.data.reason}
                                onChange={(event) => transition.setData('reason', event.currentTarget.value)}
                                rows={3}
                                placeholder="Reason"
                                className="w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                            />
                        ) : null}

                        {needsRequesterResponse ? (
                            <textarea
                                value={transition.data.requester_response}
                                onChange={(event) => transition.setData('requester_response', event.currentTarget.value)}
                                rows={3}
                                placeholder="Requester response"
                                className="w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                            />
                        ) : null}

                        {needsVendorUpdate ? (
                            <textarea
                                value={transition.data.vendor_update}
                                onChange={(event) => transition.setData('vendor_update', event.currentTarget.value)}
                                rows={3}
                                placeholder="Vendor update"
                                className="w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                            />
                        ) : null}

                        {needsResolutionSummary ? (
                            <textarea
                                value={transition.data.resolution_summary}
                                onChange={(event) => transition.setData('resolution_summary', event.currentTarget.value)}
                                rows={3}
                                placeholder="Resolution summary"
                                className="w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                            />
                        ) : null}

                        {needsReopenReason ? (
                            <textarea
                                value={transition.data.reopen_reason}
                                onChange={(event) => transition.setData('reopen_reason', event.currentTarget.value)}
                                rows={3}
                                placeholder="Reopen reason"
                                className="w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                            />
                        ) : null}

                        {needsCorrectionNote ? (
                            <textarea
                                value={transition.data.correction_note}
                                onChange={(event) => transition.setData('correction_note', event.currentTarget.value)}
                                rows={3}
                                placeholder="Correction note"
                                className="w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                            />
                        ) : null}

                        <button
                            type="submit"
                            disabled={transition.processing}
                            className="rounded-md border border-emerald-500/70 bg-emerald-500/10 px-3 py-2 text-sm font-medium text-emerald-200 transition-colors duration-200 hover:bg-emerald-500/20 disabled:opacity-60"
                        >
                            {transition.processing ? 'Submitting...' : 'Apply Transition'}
                        </button>
                    </form>
                )}
            </section>

            <TicketTimeline activities={activities} />
        </AppShell>
    );
}
