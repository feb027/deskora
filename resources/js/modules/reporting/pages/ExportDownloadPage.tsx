import { useState } from 'react';
import { Head, usePage } from '@inertiajs/react';
import { AppShell } from '@/modules/shared/components/AppShell';
import { ExportStatusBanner } from '@/modules/reporting/components/ExportStatusBanner';
import { fetchExportJobStatus } from '@/modules/reporting/api/reportingApi';
import { PageProps } from '@/types';

type DownloadProps = {
    job: {
        id: number;
        export_type: string;
        format: string;
        status: string;
        error_message?: string | null;
        expires_at?: string | null;
    };
};

export default function ExportDownloadPage() {
    const { job } = usePage<PageProps<DownloadProps>>().props;
    const [latestStatus, setLatestStatus] = useState(job.status);
    const [message, setMessage] = useState('');

    async function handleRefreshAndDownload() {
        setMessage('Checking job status...');

        try {
            const state = await fetchExportJobStatus(job.id);
            setLatestStatus(state.status);

            if (state.download_url) {
                window.location.href = state.download_url;
                setMessage('Download started.');
                return;
            }

            if (state.error_message) {
                setMessage(state.error_message);
                return;
            }

            setMessage(`Current status: ${state.status}`);
        } catch (error) {
            setMessage(error instanceof Error ? error.message : 'Unable to check status');
        }
    }

    return (
        <AppShell title={`Export Job #${job.id}`} subtitle="Pantau status job sebelum mengunduh hasil akhir.">
            <Head title={`Export ${job.id}`} />

            <div className="space-y-6">
                <ExportStatusBanner job={{ ...job, status: latestStatus }} />
                <button
                    type="button"
                    onClick={handleRefreshAndDownload}
                    className="rounded-2xl border border-[var(--color-accent)] bg-[var(--color-accent)] px-4 py-3 text-sm font-semibold text-white transition-opacity duration-200 hover:opacity-90"
                >
                    Check & Download
                </button>

                {message ? <p className="text-sm text-[var(--color-text-muted)]">{message}</p> : null}
            </div>
        </AppShell>
    );
}
