import { screen } from '@testing-library/react';
import TicketDetailPage from '@/modules/tickets/pages/TicketDetailPage';
import { renderInertia } from '@/test/render-inertia';

describe('TicketDetailPage', () => {
    it('shows the next transition in a dedicated action card', () => {
        renderInertia(<TicketDetailPage />, {
            props: {
                ticket: {
                    id: 1,
                    ticket_number: 'INC-1',
                    title: 'VPN down',
                    description: 'VPN timeout di kantor pusat.',
                    status: 'triaged',
                    priority: 'high',
                    ticket_type: 'incident',
                    assignee: null,
                    requester: { id: 2, name: 'Aqua', email: 'aqua@example.test' },
                },
                activities: [],
            },
        });

        expect(screen.getByRole('heading', { name: /Tindakan Berikutnya/i })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /Simpan Perubahan Status/i })).toBeInTheDocument();
    });
});
