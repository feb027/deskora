import { screen } from '@testing-library/react';
import PendingApprovalsPage from '@/modules/approvals/pages/PendingApprovalsPage';
import { renderInertia } from '@/test/render-inertia';

describe('PendingApprovalsPage', () => {
    it('renders the approval queue as a dedicated workspace', () => {
        renderInertia(<PendingApprovalsPage />, { props: { approvals: [] } });

        expect(screen.getByRole('heading', { name: /Pending Approvals/i })).toBeInTheDocument();
        expect(screen.getByText(/Antrean keputusan/i)).toBeInTheDocument();
    });
});
