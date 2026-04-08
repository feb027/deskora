import { screen } from '@testing-library/react';
import ExportDownloadPage from '@/modules/reporting/pages/ExportDownloadPage';
import { renderInertia } from '@/test/render-inertia';

describe('ExportDownloadPage', () => {
    it('shows pending or failed status before download is ready', () => {
        renderInertia(<ExportDownloadPage />, {
            props: {
                job: { id: 1, status: 'failed', export_type: 'tickets_summary', format: 'xlsx' },
            },
        });

        expect(screen.getByText(/Status Export/i)).toBeInTheDocument();
    });
});
