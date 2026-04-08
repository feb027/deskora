import { screen } from '@testing-library/react';
import AssetDetailPage from '@/modules/assets/pages/AssetDetailPage';
import { renderInertia } from '@/test/render-inertia';

const assetStub = {
    id: 1,
    asset_tag: 'AST-1',
    name: 'Dell Latitude',
    category: 'laptop',
    status: 'in_stock',
    serial_number: null,
    purchase_date: null,
    warranty_until: null,
    active_assignment: null,
};

describe('AssetDetailPage', () => {
    it('shows asset summary separate from assignment history', () => {
        renderInertia(<AssetDetailPage />, { props: { asset: assetStub, history: [] } });

        expect(screen.getByText(/Ringkasan Asset/i)).toBeInTheDocument();
    });
});
