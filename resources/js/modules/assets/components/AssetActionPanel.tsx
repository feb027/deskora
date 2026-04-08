import { useForm } from '@inertiajs/react';
import { SectionCard } from '@/modules/shared/components/SectionCard';
import { AssetSummary } from '@/modules/shared/types/domain';

type AssetActionPanelProps = {
    asset: AssetSummary;
    loading?: boolean;
    errors?: Record<string, string | undefined>;
};

export function AssetActionPanel({ asset, loading = false, errors = {} }: AssetActionPanelProps) {
    const assignUserForm = useForm({ assigned_to_user_id: '' });
    const assignTicketForm = useForm({ assigned_to_ticket_id: '' });
    const statusForm = useForm({ status: asset.status });

    return (
        <SectionCard
            title="Tindakan Asset"
            description="Kelola assignment user, relasi ticket, dan perubahan status asset dari satu panel kerja."
        >
            {errors.asset ? (
                <p className="mb-4 rounded-2xl border border-[var(--color-danger)] bg-[var(--color-danger-soft)] px-4 py-3 text-sm text-[var(--color-danger)]">
                    {errors.asset}
                </p>
            ) : null}

            {loading ? (
                <p className="mb-4 text-sm text-[var(--color-text-muted)]">Memuat pilihan assignment...</p>
            ) : null}

            <div className="space-y-5">
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        assignUserForm.post(route('assets.assign-user', asset.id));
                    }}
                    className="space-y-3 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] p-4"
                >
                    <h3 className="text-sm font-semibold text-[var(--color-text)]">Assign ke user</h3>
                    <input
                        value={assignUserForm.data.assigned_to_user_id}
                        onChange={(event) => assignUserForm.setData('assigned_to_user_id', event.currentTarget.value)}
                        placeholder="Masukkan user ID"
                        className="w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3 text-sm text-[var(--color-text)]"
                    />
                    <button className="rounded-2xl border border-[var(--color-accent)] bg-[var(--color-accent)] px-4 py-2 text-sm font-semibold text-white">
                        Assign User
                    </button>
                </form>

                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        assignTicketForm.post(route('assets.assign-ticket', asset.id));
                    }}
                    className="space-y-3 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] p-4"
                >
                    <h3 className="text-sm font-semibold text-[var(--color-text)]">Link ke ticket</h3>
                    <input
                        value={assignTicketForm.data.assigned_to_ticket_id}
                        onChange={(event) => assignTicketForm.setData('assigned_to_ticket_id', event.currentTarget.value)}
                        placeholder="Masukkan ticket ID"
                        className="w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3 text-sm text-[var(--color-text)]"
                    />
                    <button className="rounded-2xl border border-[var(--color-accent)] bg-[var(--color-accent)] px-4 py-2 text-sm font-semibold text-white">
                        Assign Ticket
                    </button>
                </form>

                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        statusForm.patch(route('assets.status.update', asset.id));
                    }}
                    className="space-y-3 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] p-4"
                >
                    <h3 className="text-sm font-semibold text-[var(--color-text)]">Ubah status</h3>
                    <select
                        value={statusForm.data.status}
                        onChange={(event) => statusForm.setData('status', event.currentTarget.value)}
                        className="w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3 text-sm text-[var(--color-text)]"
                    >
                        <option value="in_stock">in_stock</option>
                        <option value="in_use">in_use</option>
                        <option value="maintenance">maintenance</option>
                        <option value="retired">retired</option>
                    </select>
                    <div className="flex gap-3">
                        <button className="rounded-2xl border border-[var(--color-accent)] bg-[var(--color-accent)] px-4 py-2 text-sm font-semibold text-white">
                            Simpan Status
                        </button>
                        <button
                            type="button"
                            onClick={() => statusForm.post(route('assets.unassign', asset.id))}
                            className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-2 text-sm font-semibold text-[var(--color-text)]"
                        >
                            Unassign
                        </button>
                    </div>
                </form>
            </div>
        </SectionCard>
    );
}
