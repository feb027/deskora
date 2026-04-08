import { screen } from '@testing-library/react';
import SlaBreachListPage from '@/modules/sla/pages/SlaBreachListPage';
import { renderInertia } from '@/test/render-inertia';

describe('SlaBreachListPage', () => {
    it('renders breach rows with a triage-oriented heading', () => {
        renderInertia(<SlaBreachListPage />, { props: { breaches: [] } });

        expect(screen.getByRole('heading', { name: /Daftar Breach/i })).toBeInTheDocument();
    });
});
