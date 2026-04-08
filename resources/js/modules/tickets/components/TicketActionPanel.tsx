import { useForm } from '@inertiajs/react';
import { SectionCard } from '@/modules/shared/components/SectionCard';
import { TicketSummary } from '@/modules/shared/types/domain';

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

export function TicketActionPanel({ ticket }: { ticket: TicketSummary }) {
    const targets = TARGET_BY_STATUS[ticket.status] ?? [];
    const form = useForm({
        to_status: targets[0] ?? ticket.status,
        expected_status: ticket.status,
        reason: '',
        requester_response: '',
        vendor_update: '',
        resolution_summary: '',
        reopen_reason: '',
        correction_note: '',
    });

    const needsReason = form.data.to_status === 'waiting_user' || form.data.to_status === 'waiting_vendor';
    const needsRequesterResponse = ticket.status === 'waiting_user' && form.data.to_status === 'in_progress';
    const needsVendorUpdate = ticket.status === 'waiting_vendor' && form.data.to_status === 'in_progress';
    const needsResolutionSummary = form.data.to_status === 'resolved';
    const needsReopenReason = form.data.to_status === 'reopened';
    const needsCorrectionNote = ticket.status === 'rejected' && form.data.to_status === 'triaged';

    return (
        <SectionCard title="Tindakan Berikutnya" description="Area kerja utama untuk menjalankan transition status berikutnya secara aman.">
            {targets.length === 0 ? (
                <p className="text-sm leading-6 text-[var(--color-text-muted)]">
                    Tidak ada transition lanjutan yang tersedia dari status saat ini.
                </p>
            ) : (
                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(route('tickets.transitions.store', ticket.id));
                    }}
                >
                    <label className="block text-sm font-medium text-[var(--color-text)]">
                        Status tujuan
                        <select
                            value={form.data.to_status}
                            onChange={(event) => form.setData('to_status', event.currentTarget.value)}
                            className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                        >
                            {targets.map((target) => (
                                <option key={target} value={target}>
                                    {target}
                                </option>
                            ))}
                        </select>
                    </label>

                    {needsReason ? (
                        <label className="block text-sm font-medium text-[var(--color-text)]">
                            Alasan perpindahan
                            <textarea
                                rows={3}
                                value={form.data.reason}
                                onChange={(event) => form.setData('reason', event.currentTarget.value)}
                                className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                            />
                        </label>
                    ) : null}

                    {needsRequesterResponse ? (
                        <label className="block text-sm font-medium text-[var(--color-text)]">
                            Respons requester
                            <textarea
                                rows={3}
                                value={form.data.requester_response}
                                onChange={(event) => form.setData('requester_response', event.currentTarget.value)}
                                className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                            />
                        </label>
                    ) : null}

                    {needsVendorUpdate ? (
                        <label className="block text-sm font-medium text-[var(--color-text)]">
                            Update vendor
                            <textarea
                                rows={3}
                                value={form.data.vendor_update}
                                onChange={(event) => form.setData('vendor_update', event.currentTarget.value)}
                                className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                            />
                        </label>
                    ) : null}

                    {needsResolutionSummary ? (
                        <label className="block text-sm font-medium text-[var(--color-text)]">
                            Ringkasan resolusi
                            <textarea
                                rows={3}
                                value={form.data.resolution_summary}
                                onChange={(event) => form.setData('resolution_summary', event.currentTarget.value)}
                                className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                            />
                        </label>
                    ) : null}

                    {needsReopenReason ? (
                        <label className="block text-sm font-medium text-[var(--color-text)]">
                            Alasan reopen
                            <textarea
                                rows={3}
                                value={form.data.reopen_reason}
                                onChange={(event) => form.setData('reopen_reason', event.currentTarget.value)}
                                className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                            />
                        </label>
                    ) : null}

                    {needsCorrectionNote ? (
                        <label className="block text-sm font-medium text-[var(--color-text)]">
                            Catatan koreksi
                            <textarea
                                rows={3}
                                value={form.data.correction_note}
                                onChange={(event) => form.setData('correction_note', event.currentTarget.value)}
                                className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                            />
                        </label>
                    ) : null}

                    <button
                        type="submit"
                        disabled={form.processing}
                        className="inline-flex w-full items-center justify-center rounded-2xl border border-[var(--color-accent)] bg-[var(--color-accent)] px-4 py-3 text-sm font-semibold text-white transition-opacity duration-200 hover:opacity-90 disabled:opacity-60"
                    >
                        {form.processing ? 'Menyimpan...' : 'Simpan Perubahan Status'}
                    </button>
                </form>
            )}
        </SectionCard>
    );
}
