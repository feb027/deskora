import { useMemo, useState } from 'react';
import { Head, usePage } from '@inertiajs/react';
import { AppShell } from '@/modules/shared/components/AppShell';
import { PageHeader } from '@/modules/shared/components/PageHeader';
import { TicketSummary } from '@/modules/shared/types/domain';
import { TicketFilterBar } from '@/modules/tickets/components/TicketFilterBar';
import { TicketTable } from '@/modules/tickets/components/TicketTable';
import { PageProps } from '@/types';

type TicketListPageProps = {
    tickets: TicketSummary[];
};

export default function TicketListPage() {
    const { tickets } = usePage<PageProps<TicketListPageProps>>().props;
    const [filters, setFilters] = useState({ query: '', status: 'all' });

    const visibleTickets = useMemo(() => {
        const normalizedQuery = filters.query.trim().toLowerCase();

        return tickets.filter((ticket) => {
            const matchesStatus = filters.status === 'all' || ticket.status === filters.status;
            const haystack = [
                ticket.ticket_number,
                ticket.title,
                ticket.priority,
                ticket.status,
                ticket.requester?.name ?? '',
                ticket.assignee?.name ?? '',
            ]
                .join(' ')
                .toLowerCase();

            const matchesQuery = normalizedQuery === '' || haystack.includes(normalizedQuery);

            return matchesStatus && matchesQuery;
        });
    }, [filters, tickets]);

    return (
        <AppShell title="Tickets" subtitle="Pantau dan tindaklanjuti antrean ticket yang sedang berjalan.">
            <Head title="Tickets" />

            <PageHeader
                eyebrow="Operasional"
                title="Antrean kerja"
                description={`Menampilkan ${visibleTickets.length} dari ${tickets.length} ticket dalam workspace saat ini.`}
                primaryAction={{ label: 'Buat Ticket', href: route('tickets.create') }}
            />
            <TicketFilterBar value={filters} onChange={setFilters} />
            <TicketTable rows={visibleTickets} />
        </AppShell>
    );
}
