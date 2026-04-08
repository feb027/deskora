import { AppShell } from '@/modules/shared/components/AppShell';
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
        <AppShell title="Create Ticket" subtitle="Submit new issue/request">
            <Head title="Create Ticket" />

            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(route('tickets.store'));
                }}
                className="space-y-4 rounded-xl border border-slate-800 bg-slate-900/70 p-5"
            >
                <label className="block text-sm text-slate-300">
                    Title
                    <input
                        value={form.data.title}
                        onChange={(event) => form.setData('title', event.currentTarget.value)}
                        className="mt-1 w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                    />
                </label>

                <label className="block text-sm text-slate-300">
                    Description
                    <textarea
                        value={form.data.description}
                        onChange={(event) => form.setData('description', event.currentTarget.value)}
                        rows={5}
                        className="mt-1 w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                    />
                </label>

                <div className="grid gap-4 md:grid-cols-2">
                    <label className="block text-sm text-slate-300">
                        Priority
                        <select
                            value={form.data.priority}
                            onChange={(event) => form.setData('priority', event.currentTarget.value)}
                            className="mt-1 w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                        >
                            <option value="low">low</option>
                            <option value="medium">medium</option>
                            <option value="high">high</option>
                            <option value="critical">critical</option>
                        </select>
                    </label>

                    <label className="block text-sm text-slate-300">
                        Ticket Type
                        <select
                            value={form.data.ticket_type}
                            onChange={(event) => form.setData('ticket_type', event.currentTarget.value)}
                            className="mt-1 w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                        >
                            <option value="incident">incident</option>
                            <option value="service_request">service_request</option>
                            <option value="access_request">access_request</option>
                        </select>
                    </label>
                </div>

                <button
                    type="submit"
                    disabled={form.processing}
                    className="rounded-md border border-emerald-500/70 bg-emerald-500/10 px-4 py-2 text-sm font-medium text-emerald-200 transition-colors duration-200 hover:bg-emerald-500/20 disabled:opacity-60"
                >
                    {form.processing ? 'Submitting...' : 'Submit Ticket'}
                </button>
            </form>
        </AppShell>
    );
}
