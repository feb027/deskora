import { render, screen } from '@testing-library/react';
import { SlaKpiCards } from '@/modules/sla/components/SlaKpiCards';

describe('SlaKpiCards', () => {
    it('emphasizes healthy and urgent SLA states separately', () => {
        render(<SlaKpiCards metrics={{ active: 8, paused: 1, breached: 2, completed: 14 }} />);

        expect(screen.getByText(/Timer aktif/i)).toBeInTheDocument();
        expect(screen.getByText(/SLA breach/i)).toBeInTheDocument();
    });
});
