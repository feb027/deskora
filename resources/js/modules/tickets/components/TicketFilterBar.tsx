type TicketFilterState = {
    query: string;
    status: string;
};

type TicketFilterBarProps = {
    value: TicketFilterState;
    onChange: (next: TicketFilterState) => void;
};

const statusOptions = [
    { value: 'all', label: 'Semua status' },
    { value: 'new', label: 'New' },
    { value: 'triaged', label: 'Triaged' },
    { value: 'approval_l1', label: 'Approval L1' },
    { value: 'approval_l2', label: 'Approval L2' },
    { value: 'in_progress', label: 'In Progress' },
    { value: 'waiting_user', label: 'Waiting User' },
    { value: 'waiting_vendor', label: 'Waiting Vendor' },
    { value: 'resolved', label: 'Resolved' },
    { value: 'closed', label: 'Closed' },
    { value: 'reopened', label: 'Reopened' },
    { value: 'rejected', label: 'Rejected' },
];

export function TicketFilterBar({ value, onChange }: TicketFilterBarProps) {
    return (
        <section
            role="search"
            aria-label="Filter tickets"
            className="mb-6 grid gap-4 rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 shadow-[var(--shadow-card)] lg:grid-cols-[minmax(0,1fr)_220px]"
        >
            <label className="block text-sm font-medium text-[var(--color-text)]">
                Cari ticket
                <input
                    value={value.query}
                    onChange={(event) => onChange({ ...value, query: event.currentTarget.value })}
                    placeholder="Cari nomor ticket, judul, requester, atau assignee"
                    className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)] placeholder:text-[var(--color-text-muted)]"
                />
            </label>

            <label className="block text-sm font-medium text-[var(--color-text)]">
                Status
                <select
                    value={value.status}
                    onChange={(event) => onChange({ ...value, status: event.currentTarget.value })}
                    className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                >
                    {statusOptions.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </select>
            </label>
        </section>
    );
}
