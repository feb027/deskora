import { screen } from '@testing-library/react';
import AssetCreatePage from '@/modules/assets/pages/AssetCreatePage';
import { renderInertia } from '@/test/render-inertia';

describe('AssetCreatePage', () => {
    it('renders a dedicated asset creation page instead of mixing it into inventory list', () => {
        renderInertia(<AssetCreatePage />);

        expect(screen.getByRole('heading', { name: /Buat Asset Baru/i })).toBeInTheDocument();
    });
});
