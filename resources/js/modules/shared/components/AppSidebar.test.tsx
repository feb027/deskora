import { screen } from '@testing-library/react';
import { AppSidebar } from '@/modules/shared/components/AppSidebar';
import { renderInertia } from '@/test/render-inertia';

describe('AppSidebar', () => {
    it('marks the active module link with aria-current', () => {
        renderInertia(<AppSidebar />, {
            props: {
                auth: {
                    user: { id: 1, name: 'Deskora User', email: 'user@example.test' },
                    roles: ['admin'],
                    permissions: ['*'],
                },
            },
            url: '/tickets',
        });

        expect(screen.getByRole('link', { name: 'Tickets' })).toHaveAttribute('aria-current', 'page');
    });

    it('shows approvals only for admin and technician roles', () => {
        renderInertia(<AppSidebar />, {
            props: {
                auth: {
                    user: { id: 1, name: 'Tech', email: 'tech@example.test' },
                    roles: ['technician'],
                    permissions: [],
                },
            },
            url: '/dashboard',
        });

        expect(screen.getByRole('link', { name: /Approvals/i })).toBeInTheDocument();
    });

    it('hides approvals from requester navigation', () => {
        renderInertia(<AppSidebar />, {
            props: {
                auth: {
                    user: { id: 1, name: 'Requester', email: 'user@example.test' },
                    roles: ['user'],
                    permissions: [],
                },
            },
            url: '/dashboard',
        });

        expect(screen.queryByRole('link', { name: /Approvals/i })).not.toBeInTheDocument();
    });
});
