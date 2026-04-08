import { screen } from '@testing-library/react';
import SlaDashboardPage from '@/modules/sla/pages/SlaDashboardPage';
import { renderInertia } from '@/test/render-inertia';

describe('SlaDashboardPage', () => {
    it('separates health summary from breach triage', () => {
        renderInertia(<SlaDashboardPage />, {
            props: { metrics: { active: 8, paused: 1, breached: 2, completed: 14 }, breaches: [] },
        });

        expect(screen.getByRole('heading', { name: /Kesehatan SLA/i })).toBeInTheDocument();
        expect(screen.getByRole('heading', { name: /Perlu Ditindaklanjuti/i })).toBeInTheDocument();
    });
});
