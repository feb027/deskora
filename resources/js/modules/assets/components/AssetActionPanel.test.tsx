import { render, screen } from '@testing-library/react';
import { AssetActionPanel } from '@/modules/assets/components/AssetActionPanel';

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

describe('AssetActionPanel', () => {
    it('renders empty, loading, and error states for assignment controls', () => {
        render(<AssetActionPanel asset={assetStub} loading errors={{ asset: 'invalid-transition' }} />);

        expect(screen.getByText(/invalid-transition/i)).toBeInTheDocument();
        expect(screen.getByText(/Memuat pilihan assignment/i)).toBeInTheDocument();
    });
});
