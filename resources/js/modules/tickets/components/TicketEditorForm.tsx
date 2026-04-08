import { SectionCard } from '@/modules/shared/components/SectionCard';

type TicketEditorFormData = {
    title: string;
    description: string;
    priority: string;
    ticket_type: string;
};

type TicketEditorFormProps = {
    mode: 'create' | 'edit';
    form: {
        data: TicketEditorFormData;
        setData: (key: keyof TicketEditorFormData, value: string) => void;
        errors: Partial<Record<keyof TicketEditorFormData, string>>;
        processing: boolean;
    };
};

export function TicketEditorForm({ mode, form }: TicketEditorFormProps) {
    return (
        <SectionCard
            title="Detail Ticket"
            description="Lengkapi data pokok ticket agar tim lain bisa membaca konteksnya tanpa menebak-nebak."
        >
            <div className="space-y-4">
                <div>
                    <label className="block text-sm font-medium text-[var(--color-text)]" htmlFor="ticket-title">
                        Judul Ticket
                    </label>
                    <p className="mt-1 text-xs text-[var(--color-text-muted)]">
                        Isi informasi inti masalah atau request secara singkat dan spesifik.
                    </p>
                    <input
                        id="ticket-title"
                        value={form.data.title}
                        onChange={(event) => form.setData('title', event.currentTarget.value)}
                        className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                    />
                    {form.errors.title ? <p className="mt-1 text-xs text-[var(--color-danger)]">{form.errors.title}</p> : null}
                </div>

                <div>
                    <label className="block text-sm font-medium text-[var(--color-text)]" htmlFor="ticket-description">
                        Deskripsi
                    </label>
                    <p className="mt-1 text-xs text-[var(--color-text-muted)]">
                        Jelaskan konteks, gejala, dan dampak agar teknisi bisa triage lebih cepat.
                    </p>
                    <textarea
                        id="ticket-description"
                        rows={6}
                        value={form.data.description}
                        onChange={(event) => form.setData('description', event.currentTarget.value)}
                        className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                    />
                    {form.errors.description ? <p className="mt-1 text-xs text-[var(--color-danger)]">{form.errors.description}</p> : null}
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                    <div>
                        <label className="block text-sm font-medium text-[var(--color-text)]" htmlFor="ticket-priority">
                            Prioritas
                        </label>
                        <select
                            id="ticket-priority"
                            value={form.data.priority}
                            onChange={(event) => form.setData('priority', event.currentTarget.value)}
                            className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                        >
                            <option value="low">low</option>
                            <option value="medium">medium</option>
                            <option value="high">high</option>
                            <option value="critical">critical</option>
                        </select>
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-[var(--color-text)]" htmlFor="ticket-type">
                            Jenis Ticket
                        </label>
                        <select
                            id="ticket-type"
                            value={form.data.ticket_type}
                            onChange={(event) => form.setData('ticket_type', event.currentTarget.value)}
                            className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                        >
                            <option value="incident">incident</option>
                            <option value="service_request">service_request</option>
                            <option value="access_request">access_request</option>
                        </select>
                    </div>
                </div>

                <div className="flex items-center justify-end">
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="inline-flex items-center justify-center rounded-2xl border border-[var(--color-accent)] bg-[var(--color-accent)] px-4 py-3 text-sm font-semibold text-white transition-opacity duration-200 hover:opacity-90 disabled:opacity-60"
                    >
                        {form.processing ? (mode === 'create' ? 'Menyimpan...' : 'Memperbarui...') : mode === 'create' ? 'Buat Ticket' : 'Simpan Perubahan'}
                    </button>
                </div>
            </div>
        </SectionCard>
    );
}
