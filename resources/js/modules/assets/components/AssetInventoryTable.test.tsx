import { render, screen } from '@testing-library/react';
import { AssetInventoryTable } from '@/modules/assets/components/AssetInventoryTable';

describe('AssetInventoryTable', () => {
    it('renders asset inventory rows and assignment summary', () => {
        render(
            <AssetInventoryTable
                assets={[
                    {
                        id: 1,
                        asset_tag: 'AST-1',
                        name: 'Dell Latitude',
                        category: 'laptop',
                        status: 'in_stock',
                        active_assignment: null,
                    },
                ]}
            />,
        );

        expect(screen.getByText('AST-1')).toBeInTheDocument();
        expect(screen.getByText(/Belum diassign/i)).toBeInTheDocument();
    });
});
