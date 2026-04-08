import { Head, usePage } from '@inertiajs/react';
import { DashboardBreachPanel } from '@/modules/dashboard/components/DashboardBreachPanel';
import { DashboardMetricGrid } from '@/modules/dashboard/components/DashboardMetricGrid';
import { DashboardQuickActions } from '@/modules/dashboard/components/DashboardQuickActions';
import { DashboardQueuePanel } from '@/modules/dashboard/components/DashboardQueuePanel';
import { AppShell } from '@/modules/shared/components/AppShell';
import { PageProps } from '@/types';

type DashboardMetricMap = {
    open_tickets: number;
    pending_approvals: number;
    active_sla: number;
    breached_sla: number;
    assigned_assets: number;
};

type DashboardTicket = {
    id: number;
    ticket_number: string;
    title: string;
    priority: string;
    status: string;
    requester_name?: string | null;
    assignee_name?: string | null;
    updated_at?: string | null;
};

type DashboardApproval = {
    id: number;
    ticket_id: number;
    state: string;
    level: number;
    version: number;
    ticket?: {
        id: number;
        ticket_number: string;
        title: string;
        priority: string;
        status: string;
    } | null;
    created_at?: string | null;
};

type DashboardBreach = {
    id: number;
    ticket_id: number;
    state: string;
    resolution_due_at?: string | null;
    breached_resolution_at?: string | null;
    ticket?: {
        id: number;
        ticket_number: string;
        title: string;
        status: string;
    } | null;
};

type DashboardPageProps = {
    greeting: {
        name: string;
    };
    metrics: DashboardMetricMap;
    quick_links: Array<{ label: string; href: string }>;
    recent_tickets: DashboardTicket[];
    pending_approvals: DashboardApproval[];
    recent_breaches: DashboardBreach[];
};

export default function DashboardPage() {
    const { greeting, metrics, quick_links, recent_tickets, pending_approvals, recent_breaches } =
        usePage<PageProps<DashboardPageProps>>().props;

    return (
        <AppShell title="Dashboard" subtitle={`Halo ${greeting.name}, ini ringkasan workload hari ini.`}>
            <Head title="Dashboard" />

            <div className="space-y-6">
                <DashboardMetricGrid metrics={metrics} />

                <div className="grid gap-6 xl:grid-cols-[minmax(0,1.4fr)_minmax(320px,0.8fr)]">
                    <DashboardQueuePanel tickets={recent_tickets} approvals={pending_approvals} />
                    <DashboardQuickActions quickLinks={quick_links} />
                </div>

                <DashboardBreachPanel breaches={recent_breaches} />
            </div>
        </AppShell>
    );
}
