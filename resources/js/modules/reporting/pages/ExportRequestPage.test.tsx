import { screen } from '@testing-library/react';
import ExportRequestPage from '@/modules/reporting/pages/ExportRequestPage';
import { renderInertia } from '@/test/render-inertia';

describe('ExportRequestPage', () => {
    it('renders export filters and submission CTA in one focused workspace', () => {
        renderInertia(<ExportRequestPage />, {
            props: {
                allowed_export_types: ['tickets_summary', 'sla_breaches'],
                allowed_formats: ['xlsx', 'pdf'],
            },
        });

        expect(screen.getByRole('heading', { name: /Buat Export/i })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /Jadwalkan Export/i })).toBeInTheDocument();
    });
});
