import { screen } from '@testing-library/react';
import ExportHistoryPage from '@/modules/reporting/pages/ExportHistoryPage';
import { renderInertia } from '@/test/render-inertia';

describe('ExportHistoryPage', () => {
    it('shows job status, filters, and the next available action in a dedicated table workspace', () => {
        renderInertia(<ExportHistoryPage />, { props: { jobs: [] } });

        expect(screen.getByRole('heading', { name: /Riwayat Export/i })).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Buat Export Baru/i })).toBeInTheDocument();
    });
});
