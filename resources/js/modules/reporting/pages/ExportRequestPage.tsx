import { AppShell } from '@/modules/shared/components/AppShell';
import { requestExport } from '@/modules/reporting/api/reportingApi';
import { Head, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';
import { FormEvent, useMemo, useState } from 'react';

type ExportRequestProps = {
    allowed_export_types: string[];
    allowed_formats: string[];
};

export default function ExportRequestPage() {
    const { allowed_export_types, allowed_formats } = usePage<PageProps<ExportRequestProps>>().props;

    const defaultType = useMemo(() => allowed_export_types[0] ?? 'tickets_summary', [allowed_export_types]);
    const defaultFormat = useMemo(() => allowed_formats[0] ?? 'xlsx', [allowed_formats]);

    const [exportType, setExportType] = useState(defaultType);
    const [format, setFormat] = useState(defaultFormat);
    const [dateFrom, setDateFrom] = useState('');
    const [dateTo, setDateTo] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [result, setResult] = useState<string>('');

    async function onSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        setSubmitting(true);
        setResult('');

        try {
            const response = await requestExport({
                export_type: exportType,
                format,
                filters: {
                    date_from: dateFrom || undefined,
                    date_to: dateTo || undefined,
                },
            });

            if (response.job) {
                setResult(`Export queued with job ID ${response.job.id}.`);
            } else if (response.existing_job_id) {
                setResult(`Existing queued job found: ${response.existing_job_id}.`);
            } else {
                setResult('Export request submitted.');
            }
        } catch (error) {
            setResult(error instanceof Error ? error.message : 'Failed to request export');
        } finally {
            setSubmitting(false);
        }
    }

    return (
        <AppShell title="Request Export" subtitle="Generate PDF/Excel asynchronously">
            <Head title="Request Export" />

            <form onSubmit={onSubmit} className="space-y-4 rounded-xl border border-slate-800 bg-slate-900/70 p-5">
                <label className="block text-sm text-slate-300">
                    Export Type
                    <select
                        value={exportType}
                        onChange={(event) => setExportType(event.currentTarget.value)}
                        className="mt-1 w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                    >
                        {allowed_export_types.map((type) => (
                            <option key={type} value={type}>
                                {type}
                            </option>
                        ))}
                    </select>
                </label>

                <label className="block text-sm text-slate-300">
                    Format
                    <select
                        value={format}
                        onChange={(event) => setFormat(event.currentTarget.value)}
                        className="mt-1 w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                    >
                        {allowed_formats.map((item) => (
                            <option key={item} value={item}>
                                {item}
                            </option>
                        ))}
                    </select>
                </label>

                <div className="grid gap-4 md:grid-cols-2">
                    <label className="block text-sm text-slate-300">
                        Date From
                        <input
                            type="date"
                            value={dateFrom}
                            onChange={(event) => setDateFrom(event.currentTarget.value)}
                            className="mt-1 w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                        />
                    </label>
                    <label className="block text-sm text-slate-300">
                        Date To
                        <input
                            type="date"
                            value={dateTo}
                            onChange={(event) => setDateTo(event.currentTarget.value)}
                            className="mt-1 w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                        />
                    </label>
                </div>

                <button
                    type="submit"
                    disabled={submitting}
                    className="rounded-md border border-emerald-500/70 bg-emerald-500/10 px-4 py-2 text-sm font-medium text-emerald-200 transition-colors duration-200 hover:bg-emerald-500/20 disabled:opacity-60"
                >
                    {submitting ? 'Submitting...' : 'Request Export'}
                </button>

                {result ? <p className="text-sm text-slate-300">{result}</p> : null}
            </form>
        </AppShell>
    );
}
