import { screen } from '@testing-library/react';
import AssetAssignmentPage from '@/modules/assets/pages/AssetAssignmentPage';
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

describe('AssetAssignmentPage', () => {
    it('keeps assignment actions in a dedicated action panel', () => {
        renderInertia(<AssetAssignmentPage />, { props: { asset: assetStub, history: [] } });

        expect(screen.getByText(/Tindakan Asset/i)).toBeInTheDocument();
    });
});
