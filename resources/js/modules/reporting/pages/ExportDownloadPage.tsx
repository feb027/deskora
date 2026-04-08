import { AppShell } from '@/modules/shared/components/AppShell';
import { fetchExportJobStatus } from '@/modules/reporting/api/reportingApi';
import { Head, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';
import { useState } from 'react';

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
        <AppShell title={`Export Job #${job.id}`} subtitle={job.export_type}>
            <Head title={`Export ${job.id}`} />

            <section className="space-y-3 rounded-xl border border-slate-800 bg-slate-900/70 p-5 text-sm text-slate-200">
                <p>Format: {job.format}</p>
                <p>Status: {latestStatus}</p>
                <p>Expires at: {job.expires_at ?? '-'}</p>
                {job.error_message ? <p className="text-rose-300">{job.error_message}</p> : null}

                <button
                    type="button"
                    onClick={handleRefreshAndDownload}
                    className="rounded-md border border-emerald-500/70 bg-emerald-500/10 px-4 py-2 text-sm font-medium text-emerald-200 transition-colors duration-200 hover:bg-emerald-500/20"
                >
                    Check & Download
                </button>

                {message ? <p className="text-slate-300">{message}</p> : null}
            </section>
        </AppShell>
    );
}
