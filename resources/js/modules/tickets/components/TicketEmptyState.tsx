import { EmptyState } from '@/modules/shared/components/EmptyState';

type TicketEmptyStateProps = {
    title?: string;
    description?: string;
};

export function TicketEmptyState({
    title = 'Belum ada ticket yang cocok',
    description = 'Ubah filter atau buat ticket baru untuk memulai antrean kerja.',
}: TicketEmptyStateProps) {
    return <EmptyState title={title} description={description} />;
}
