import { screen } from '@testing-library/react';
import ApprovalDecisionPage from '@/modules/approvals/pages/ApprovalDecisionPage';
import { renderInertia } from '@/test/render-inertia';

describe('ApprovalDecisionPage', () => {
    it('keeps ticket context visible while decision controls stay in view', () => {
        renderInertia(<ApprovalDecisionPage />, {
            props: {
                approval: {
                    id: 10,
                    level: 1,
                    state: 'pending_l1',
                    approver_id: 5,
                    version: 1,
                    decisions: [],
                    ticket: {
                        id: 1,
                        ticket_number: 'INC-1',
                        title: 'VPN down',
                        priority: 'high',
                        ticket_type: 'incident',
                        status: 'triaged',
                        requester_id: 2,
                    },
                },
            },
        });

        expect(screen.getByText(/Ringkasan Ticket/i)).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /Approve/i })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /Reject/i })).toBeInTheDocument();
    });
});
