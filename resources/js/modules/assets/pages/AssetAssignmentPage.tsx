import { AppShell } from '@/modules/shared/components/AppShell';
import { AssetAssignmentHistory, AssetSummary } from '@/modules/shared/types/domain';
import { Head, useForm, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

type AssignmentPageProps = {
    asset: AssetSummary;
    history: AssetAssignmentHistory[];
};

export default function AssetAssignmentPage() {
    const { asset, history } = usePage<PageProps<AssignmentPageProps>>().props;

    const assignUserForm = useForm({ assigned_to_user_id: '' });
    const assignTicketForm = useForm({ assigned_to_ticket_id: '' });
    const statusForm = useForm({ status: asset.status });

    return (
        <AppShell title={`Assignment ${asset.asset_tag}`} subtitle="User/Ticket linkage and status">
            <Head title={`Assignment ${asset.asset_tag}`} />

            <div className="grid gap-5 md:grid-cols-3">
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        assignUserForm.post(route('assets.assign-user', asset.id));
                    }}
                    className="space-y-3 rounded-xl border border-slate-800 bg-slate-900/70 p-4"
                >
                    <h2 className="text-sm font-semibold uppercase tracking-[0.14em] text-slate-300">Assign To User</h2>
                    <input
                        value={assignUserForm.data.assigned_to_user_id}
                        onChange={(event) => assignUserForm.setData('assigned_to_user_id', event.currentTarget.value)}
                        placeholder="User ID"
                        className="w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                    />
                    <button className="rounded-md border border-emerald-500/70 bg-emerald-500/10 px-3 py-2 text-sm text-emerald-200">Assign User</button>
                </form>

                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        assignTicketForm.post(route('assets.assign-ticket', asset.id));
                    }}
                    className="space-y-3 rounded-xl border border-slate-800 bg-slate-900/70 p-4"
                >
                    <h2 className="text-sm font-semibold uppercase tracking-[0.14em] text-slate-300">Link To Ticket</h2>
                    <input
                        value={assignTicketForm.data.assigned_to_ticket_id}
                        onChange={(event) => assignTicketForm.setData('assigned_to_ticket_id', event.currentTarget.value)}
                        placeholder="Ticket ID"
                        className="w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                    />
                    <button className="rounded-md border border-emerald-500/70 bg-emerald-500/10 px-3 py-2 text-sm text-emerald-200">Assign Ticket</button>
                </form>

                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        statusForm.patch(route('assets.status.update', asset.id));
                    }}
                    className="space-y-3 rounded-xl border border-slate-800 bg-slate-900/70 p-4"
                >
                    <h2 className="text-sm font-semibold uppercase tracking-[0.14em] text-slate-300">Update Status</h2>
                    <select
                        value={statusForm.data.status}
                        onChange={(event) => statusForm.setData('status', event.currentTarget.value)}
                        className="w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                    >
                        <option value="in_stock">in_stock</option>
                        <option value="in_use">in_use</option>
                        <option value="maintenance">maintenance</option>
                        <option value="retired">retired</option>
                    </select>
                    <div className="flex gap-2">
                        <button className="rounded-md border border-emerald-500/70 bg-emerald-500/10 px-3 py-2 text-sm text-emerald-200">Save</button>
                        <button
                            type="button"
                            onClick={() => statusForm.post(route('assets.unassign', asset.id))}
                            className="rounded-md border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-200"
                        >
                            Unassign
                        </button>
                    </div>
                </form>
            </div>

            <section className="mt-5 rounded-xl border border-slate-800 bg-slate-900/70 p-5">
                <h2 className="mb-3 text-sm font-semibold uppercase tracking-[0.14em] text-slate-300">History</h2>
                <div className="space-y-2 text-sm text-slate-200">
                    {history.map((row) => (
                        <article key={row.id} className="rounded-md border border-slate-800 bg-slate-900 p-3">
                            <p>
                                User: {row.assigned_to_user?.name ?? '-'} | Ticket: {row.assigned_to_ticket?.ticket_number ?? '-'}
                            </p>
                            <p className="text-xs text-slate-400">
                                Assigned: {row.assigned_at ?? '-'} | Released: {row.released_at ?? '-'}
                            </p>
                        </article>
                    ))}
                    {history.length === 0 ? <p className="text-slate-400">No history.</p> : null}
                </div>
            </section>
        </AppShell>
    );
}
