import { screen } from '@testing-library/react';
import { AppShell } from '@/modules/shared/components/AppShell';
import { renderInertia } from '@/test/render-inertia';

describe('AppShell', () => {
    it('renders sidebar navigation and the page title together', () => {
        renderInertia(<AppShell title="Tickets">content</AppShell>);

        expect(screen.getByRole('navigation', { name: /main navigation/i })).toBeInTheDocument();
        expect(screen.getByRole('heading', { name: 'Tickets' })).toBeInTheDocument();
    });

    it('renders a mobile navigation trigger', () => {
        renderInertia(<AppShell title="Tickets">content</AppShell>);

        expect(screen.getByRole('button', { name: /menu navigasi/i })).toBeInTheDocument();
    });
});
