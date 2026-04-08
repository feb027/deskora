import { AppShell } from '@/modules/shared/components/AppShell';
import { PageHeader } from '@/modules/shared/components/PageHeader';
import { TicketEditorForm } from '@/modules/tickets/components/TicketEditorForm';
import { Head, useForm, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

type CreateProps = {
    defaults: {
        priority: string;
        ticket_type: string;
    };
};

export default function TicketCreatePage() {
    const { defaults } = usePage<PageProps<CreateProps>>().props;

    const form = useForm({
        title: '',
        description: '',
        priority: defaults.priority,
        ticket_type: defaults.ticket_type,
    });

    return (
        <AppShell title="Buat Ticket" subtitle="Susun ticket baru dengan konteks yang jelas dan mudah ditindaklanjuti.">
            <Head title="Create Ticket" />

            <PageHeader
                eyebrow="Ticketing"
                title="Form pengajuan"
                description="Isi detail masalah atau request secara ringkas agar tim operasional bisa langsung triage."
            />
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(route('tickets.store'));
                }}
                className="space-y-6"
            >
                <TicketEditorForm mode="create" form={form} />
            </form>
        </AppShell>
    );
}
