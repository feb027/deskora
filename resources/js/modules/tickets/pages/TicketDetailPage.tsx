import { AppShell } from '@/modules/shared/components/AppShell';
import { TicketActivity, TicketSummary } from '@/modules/shared/types/domain';
import { TicketActionPanel } from '@/modules/tickets/components/TicketActionPanel';
import { TicketSummaryPanel } from '@/modules/tickets/components/TicketSummaryPanel';
import { TicketTimeline } from '@/modules/tickets/components/TicketTimeline';
import { Head, Link, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

type TicketDetailProps = {
    ticket: TicketSummary;
    activities: TicketActivity[];
};

export default function TicketDetailPage() {
    const { ticket, activities } = usePage<PageProps<TicketDetailProps>>().props;

    return (
        <AppShell title={ticket.ticket_number} subtitle={ticket.title}>
            <Head title={ticket.ticket_number} />

            <div className="mb-5 flex items-center gap-2">
                <Link
                    href={route('tickets.edit', ticket.id)}
                    className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-2 text-sm font-medium text-[var(--color-text)] transition-colors duration-200 hover:border-[var(--color-accent)] hover:text-[var(--color-accent)]"
                >
                    Edit Ticket
                </Link>
            </div>

            <div className="grid gap-6 xl:grid-cols-[minmax(0,1.4fr)_380px]">
                <div className="space-y-6">
                    <TicketSummaryPanel ticket={ticket} />
                    <TicketTimeline activities={activities} />
                </div>
                <TicketActionPanel ticket={ticket} />
            </div>
        </AppShell>
    );
}
