import { screen } from '@testing-library/react';
import DashboardPage from '@/modules/dashboard/pages/DashboardPage';
import { renderInertia } from '@/test/render-inertia';

describe('DashboardPage', () => {
    it('renders quick actions separately from active workload panels', () => {
        renderInertia(<DashboardPage />, {
            props: {
                greeting: { name: 'Aqua' },
                metrics: {
                    open_tickets: 4,
                    pending_approvals: 2,
                    active_sla: 3,
                    breached_sla: 1,
                    assigned_assets: 7,
                },
                quick_links: [{ label: 'Buat Ticket', href: '/tickets/create' }],
                recent_tickets: [],
                pending_approvals: [],
                recent_breaches: [],
            },
        });

        expect(screen.getByRole('heading', { name: /Ringkasan Operasional/i })).toBeInTheDocument();
        expect(screen.getByRole('heading', { name: /Butuh Tindakan/i })).toBeInTheDocument();
        expect(screen.getByRole('heading', { name: /Aksi Cepat/i })).toBeInTheDocument();
    });
});
