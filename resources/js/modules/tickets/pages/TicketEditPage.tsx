import { AppShell } from '@/modules/shared/components/AppShell';
import { PageHeader } from '@/modules/shared/components/PageHeader';
import { TicketSummary } from '@/modules/shared/types/domain';
import { TicketEditorForm } from '@/modules/tickets/components/TicketEditorForm';
import { Head, useForm, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

type EditProps = {
    ticket: TicketSummary;
};

export default function TicketEditPage() {
    const { ticket } = usePage<PageProps<EditProps>>().props;

    const form = useForm({
        title: ticket.title,
        description: ticket.description,
        priority: ticket.priority,
        ticket_type: ticket.ticket_type,
    });

    return (
        <AppShell title={`Edit ${ticket.ticket_number}`} subtitle="Rapikan detail ticket tanpa kehilangan konteks kerja yang sudah berjalan.">
            <Head title="Edit Ticket" />

            <PageHeader
                eyebrow="Ticketing"
                title="Perbarui detail"
                description="Pastikan judul, deskripsi, prioritas, dan jenis ticket tetap akurat untuk tim yang menanganinya."
            />
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    form.patch(route('tickets.update', ticket.id));
                }}
                className="space-y-6"
            >
                <TicketEditorForm mode="edit" form={form} />
            </form>
        </AppShell>
    );
}
