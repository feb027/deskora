import { render, screen } from '@testing-library/react';
import { vi } from 'vitest';
import { TicketEditorForm } from '@/modules/tickets/components/TicketEditorForm';

const formStub = {
    data: {
        title: '',
        description: '',
        priority: 'medium',
        ticket_type: 'incident',
    },
    setData: vi.fn(),
    errors: {},
    processing: false,
};

describe('TicketEditorForm', () => {
    it('renders helper text for the key ticket fields', () => {
        render(<TicketEditorForm mode="create" form={formStub} />);

        expect(screen.getByText(/Isi informasi inti/i)).toBeInTheDocument();
        expect(screen.getByLabelText(/Judul Ticket/i)).toBeInTheDocument();
    });
});
