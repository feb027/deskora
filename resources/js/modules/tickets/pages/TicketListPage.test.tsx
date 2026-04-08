import { screen } from '@testing-library/react';
import TicketListPage from '@/modules/tickets/pages/TicketListPage';
import { renderInertia } from '@/test/render-inertia';

describe('TicketListPage', () => {
    it('renders the filter bar and primary create CTA together', () => {
        renderInertia(<TicketListPage />, { props: { tickets: [] } });

        expect(screen.getByRole('heading', { name: 'Tickets' })).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Buat Ticket/i })).toBeInTheDocument();
        expect(screen.getByRole('search')).toBeInTheDocument();
    });
});
