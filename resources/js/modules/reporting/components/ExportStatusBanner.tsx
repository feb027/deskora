import { SectionCard } from '@/modules/shared/components/SectionCard';
import { StatusBadge } from '@/modules/shared/components/StatusBadge';
import { ExportJobSummary } from '@/modules/shared/types/domain';

type ExportStatusBannerProps =
    | { jobs: ExportJobSummary[]; job?: never }
    | {
          jobs?: never;
          job: {
              id: number;
              export_type: string;
              format: string;
              status: string;
              error_message?: string | null;
              expires_at?: string | null;
          };
      };

function toneFromStatus(status: string): 'neutral' | 'warning' | 'danger' | 'success' {
    if (status === 'failed') {
        return 'danger';
    }

    if (status === 'completed') {
        return 'success';
    }

    if (status === 'queued' || status === 'processing') {
        return 'warning';
    }

    return 'neutral';
}

export function ExportStatusBanner(props: ExportStatusBannerProps) {
    if (props.job) {
        const job = props.job;

        return (
            <SectionCard title="Status Export" description="Pantau status job ini sebelum mengunduh hasil atau mengulang proses export.">
                <div className="flex flex-wrap items-center gap-2">
                    <StatusBadge tone={toneFromStatus(job.status)}>{job.status}</StatusBadge>
                    <StatusBadge>{job.format}</StatusBadge>
                </div>

                <div className="mt-4 space-y-2 text-sm text-[var(--color-text)]">
                    <p>Job #{job.id}</p>
                    <p>Jenis export: {job.export_type}</p>
                    <p>Expires at: {job.expires_at ?? '-'}</p>
                    {job.error_message ? <p className="text-[var(--color-danger)]">{job.error_message}</p> : null}
                </div>
            </SectionCard>
        );
    }

    const jobs = props.jobs ?? [];
    const queued = jobs.filter((job) => job.status === 'queued' || job.status === 'processing').length;
    const failed = jobs.filter((job) => job.status === 'failed').length;
    const completed = jobs.filter((job) => job.status === 'completed').length;

    return (
        <SectionCard
            title="Status job export"
            description="Ringkasan cepat untuk melihat job yang masih berjalan, gagal, atau siap diunduh."
        >
            <div className="flex flex-wrap gap-3">
                <StatusBadge tone="warning">{queued} berjalan</StatusBadge>
                <StatusBadge tone="danger">{failed} gagal</StatusBadge>
                <StatusBadge tone="success">{completed} selesai</StatusBadge>
            </div>
        </SectionCard>
    );
}
