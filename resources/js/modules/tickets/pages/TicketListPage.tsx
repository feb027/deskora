import { AppShell } from '@/modules/shared/components/AppShell';
import { TicketTable } from '@/modules/tickets/components/TicketTable';
import { TicketSummary } from '@/modules/shared/types/domain';
import { Head, Link, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

type TicketListPageProps = {
    tickets: TicketSummary[];
};

export default function TicketListPage() {
    const { tickets } = usePage<PageProps<TicketListPageProps>>().props;

    return (
        <AppShell title="Tickets" subtitle="Operational ticket queue">
            <Head title="Tickets" />

            <div className="mb-4 flex items-center justify-between gap-3">
                <p className="text-sm text-slate-400">Total {tickets.length} tiket terbaru.</p>
                <Link
                    href={route('tickets.create')}
                    className="rounded-md border border-emerald-500/70 bg-emerald-500/10 px-3 py-2 text-sm font-medium text-emerald-200 transition-colors duration-200 hover:bg-emerald-500/20"
                >
                    Buat Ticket
                </Link>
            </div>

            <TicketTable rows={tickets} />
        </AppShell>
    );
}
