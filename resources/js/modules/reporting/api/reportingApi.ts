import { ExportJobSummary } from '@/modules/shared/types/domain';

type ExportPayload = {
    export_type: string;
    format: string;
    filters: Record<string, unknown>;
};

function csrfToken(): string {
    const token = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');

    return token ?? '';
}

export async function requestExport(payload: ExportPayload): Promise<{ job?: ExportJobSummary; existing_job_id?: number }> {
    const response = await fetch('/reports/exports', {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(payload),
    });

    if (!response.ok && response.status !== 202) {
        throw new Error(`Request export failed: ${response.status}`);
    }

    return (await response.json()) as { job?: ExportJobSummary; existing_job_id?: number };
}

export async function fetchExportHistory(): Promise<ExportJobSummary[]> {
    const response = await fetch('/api/reports/exports/history', {
        headers: { Accept: 'application/json' },
    });

    if (!response.ok) {
        throw new Error(`Fetch export history failed: ${response.status}`);
    }

    const data = (await response.json()) as { jobs: ExportJobSummary[] };

    return data.jobs;
}

export async function fetchExportJobStatus(id: number): Promise<{
    id: number;
    export_type: string;
    format: string;
    status: string;
    download_url?: string | null;
    error_message?: string | null;
}> {
    const response = await fetch(`/reports/exports/${id}`, {
        headers: { Accept: 'application/json' },
    });

    if (!response.ok) {
        throw new Error(`Fetch export job failed: ${response.status}`);
    }

    const data = (await response.json()) as {
        job: {
            id: number;
            export_type: string;
            format: string;
            status: string;
            download_url?: string | null;
            error_message?: string | null;
        };
    };

    return data.job;
}
