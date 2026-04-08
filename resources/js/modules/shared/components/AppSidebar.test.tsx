import { screen } from '@testing-library/react';
import { AppSidebar } from '@/modules/shared/components/AppSidebar';
import { renderInertia } from '@/test/render-inertia';

describe('AppSidebar', () => {
    it('marks the active module link with aria-current', () => {
        renderInertia(<AppSidebar />, { props: { auth: { user: { id: 1, name: 'Deskora User', email: 'user@example.test' }, roles: ['admin'], permissions: ['*'] } }, url: '/tickets' });

        expect(screen.getByRole('link', { name: 'Tickets' })).toHaveAttribute('aria-current', 'page');
    });
});
