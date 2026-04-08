import { FormEvent, useMemo, useState } from 'react';
import { requestExport } from '@/modules/reporting/api/reportingApi';
import { SectionCard } from '@/modules/shared/components/SectionCard';

type ExportRequestFormProps = {
    allowedExportTypes: string[];
    allowedFormats: string[];
    helperText: string;
};

export function ExportRequestForm({ allowedExportTypes, allowedFormats, helperText }: ExportRequestFormProps) {
    const defaultType = useMemo(() => allowedExportTypes[0] ?? 'tickets_summary', [allowedExportTypes]);
    const defaultFormat = useMemo(() => allowedFormats[0] ?? 'xlsx', [allowedFormats]);

    const [exportType, setExportType] = useState(defaultType);
    const [format, setFormat] = useState(defaultFormat);
    const [dateFrom, setDateFrom] = useState('');
    const [dateTo, setDateTo] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [result, setResult] = useState('');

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
                setResult(`Export dijadwalkan dengan job #${response.job.id}.`);
            } else if (response.existing_job_id) {
                setResult(`Job yang masih berjalan ditemukan: #${response.existing_job_id}.`);
            } else {
                setResult('Permintaan export berhasil dikirim.');
            }
        } catch (error) {
            setResult(error instanceof Error ? error.message : 'Gagal menjadwalkan export');
        } finally {
            setSubmitting(false);
        }
    }

    return (
        <form onSubmit={onSubmit} className="space-y-6">
            <SectionCard title="Parameter Export" description={helperText}>
                <div className="grid gap-4 md:grid-cols-2">
                    <label className="block text-sm font-medium text-[var(--color-text)]">
                        Jenis export
                        <select
                            value={exportType}
                            onChange={(event) => setExportType(event.currentTarget.value)}
                            className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                        >
                            {allowedExportTypes.map((type) => (
                                <option key={type} value={type}>
                                    {type}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="block text-sm font-medium text-[var(--color-text)]">
                        Format
                        <select
                            value={format}
                            onChange={(event) => setFormat(event.currentTarget.value)}
                            className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                        >
                            {allowedFormats.map((item) => (
                                <option key={item} value={item}>
                                    {item}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="block text-sm font-medium text-[var(--color-text)]">
                        Date from
                        <input
                            type="date"
                            value={dateFrom}
                            onChange={(event) => setDateFrom(event.currentTarget.value)}
                            className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                        />
                    </label>

                    <label className="block text-sm font-medium text-[var(--color-text)]">
                        Date to
                        <input
                            type="date"
                            value={dateTo}
                            onChange={(event) => setDateTo(event.currentTarget.value)}
                            className="mt-2 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                        />
                    </label>
                </div>
            </SectionCard>

            <div className="flex flex-col items-start gap-3">
                <button
                    type="submit"
                    disabled={submitting}
                    className="rounded-2xl border border-[var(--color-accent)] bg-[var(--color-accent)] px-4 py-3 text-sm font-semibold text-white transition-opacity duration-200 hover:opacity-90 disabled:opacity-60"
                >
                    {submitting ? 'Menjadwalkan...' : 'Jadwalkan Export'}
                </button>

                {result ? <p className="text-sm text-[var(--color-text-muted)]">{result}</p> : null}
            </div>
        </form>
    );
}
