import { useForm } from '@inertiajs/react';
import { SectionCard } from '@/modules/shared/components/SectionCard';
import { StatusBadge } from '@/modules/shared/components/StatusBadge';
import { ApprovalSummary } from '@/modules/shared/types/domain';

export function ApprovalDecisionCard({ approval }: { approval: ApprovalSummary }) {
    const form = useForm({
        decision: 'approve',
        expected_version: approval.version,
        reason: '',
    });

    return (
        <SectionCard
            title="Keputusan Approval"
            description="Pastikan konteks ticket sesuai sebelum Anda menyetujui atau menolak approval ini."
        >
            <div className="flex items-center gap-2">
                <StatusBadge tone="warning">{approval.state}</StatusBadge>
                <StatusBadge>L{approval.level}</StatusBadge>
                <StatusBadge>v{approval.version}</StatusBadge>
            </div>

            <form
                className="mt-5 space-y-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(route('approvals.decisions.store', approval.id));
                }}
            >
                <div className="grid gap-3 md:grid-cols-2">
                    <button
                        type="button"
                        onClick={() => form.setData('decision', 'approve')}
                        className={`rounded-2xl border px-4 py-3 text-sm font-semibold transition-colors duration-200 ${
                            form.data.decision === 'approve'
                                ? 'border-[var(--color-success)] bg-[var(--color-success-soft)] text-[var(--color-success)]'
                                : 'border-[var(--color-border)] bg-[var(--color-surface-elevated)] text-[var(--color-text)]'
                        }`}
                    >
                        Approve
                    </button>
                    <button
                        type="button"
                        onClick={() => form.setData('decision', 'reject')}
                        className={`rounded-2xl border px-4 py-3 text-sm font-semibold transition-colors duration-200 ${
                            form.data.decision === 'reject'
                                ? 'border-[var(--color-danger)] bg-[var(--color-danger-soft)] text-[var(--color-danger)]'
                                : 'border-[var(--color-border)] bg-[var(--color-surface-elevated)] text-[var(--color-text)]'
                        }`}
                    >
                        Reject
                    </button>
                </div>

                <label className="block text-sm font-medium text-[var(--color-text)]">
                    Catatan keputusan
                    <textarea
                        rows={4}
                        value={form.data.reason}
                        onChange={(event) => form.setData('reason', event.currentTarget.value)}
                        placeholder="Tambahkan alasan, terutama jika memilih reject."
                        className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                    />
                </label>

                <button
                    type="submit"
                    disabled={form.processing}
                    className="inline-flex w-full items-center justify-center rounded-2xl border border-[var(--color-accent)] bg-[var(--color-accent)] px-4 py-3 text-sm font-semibold text-white transition-opacity duration-200 hover:opacity-90 disabled:opacity-60"
                >
                    {form.processing ? 'Menyimpan keputusan...' : 'Simpan Keputusan'}
                </button>
            </form>
        </SectionCard>
    );
}
