import { Head, useForm } from '@inertiajs/react';
import { AppShell } from '@/modules/shared/components/AppShell';
import { PageHeader } from '@/modules/shared/components/PageHeader';
import { SectionCard } from '@/modules/shared/components/SectionCard';

export default function AssetCreatePage() {
    const form = useForm({
        asset_tag: '',
        name: '',
        category: '',
        status: 'in_stock',
        serial_number: '',
        purchase_date: '',
        warranty_until: '',
    });

    return (
        <AppShell title="Buat Asset Baru" subtitle="Tambahkan item inventaris baru tanpa bercampur dengan tabel inventory.">
            <Head title="Buat Asset Baru" />

            <PageHeader
                eyebrow="Inventaris"
                title="Form inventaris baru"
                description="Isi data inventaris inti agar asset siap dipantau, diassign, dan dikelola statusnya."
            />

            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(route('assets.store'));
                }}
                className="space-y-6"
            >
                <SectionCard title="Detail Asset" description="Gunakan tag, nama, kategori, dan metadata dasar yang konsisten untuk inventory.">
                    <div className="grid gap-4 md:grid-cols-2">
                        <input
                            value={form.data.asset_tag}
                            onChange={(event) => form.setData('asset_tag', event.currentTarget.value)}
                            placeholder="Asset tag"
                            className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                        />
                        <input
                            value={form.data.name}
                            onChange={(event) => form.setData('name', event.currentTarget.value)}
                            placeholder="Nama asset"
                            className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                        />
                        <input
                            value={form.data.category}
                            onChange={(event) => form.setData('category', event.currentTarget.value)}
                            placeholder="Kategori"
                            className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                        />
                        <input
                            value={form.data.serial_number}
                            onChange={(event) => form.setData('serial_number', event.currentTarget.value)}
                            placeholder="Serial number"
                            className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                        />
                        <input
                            value={form.data.purchase_date}
                            onChange={(event) => form.setData('purchase_date', event.currentTarget.value)}
                            placeholder="Tanggal beli (YYYY-MM-DD)"
                            className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                        />
                        <input
                            value={form.data.warranty_until}
                            onChange={(event) => form.setData('warranty_until', event.currentTarget.value)}
                            placeholder="Garansi sampai (YYYY-MM-DD)"
                            className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)]"
                        />
                        <select
                            value={form.data.status}
                            onChange={(event) => form.setData('status', event.currentTarget.value)}
                            className="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface-elevated)] px-4 py-3 text-sm text-[var(--color-text)] md:col-span-2"
                        >
                            <option value="in_stock">in_stock</option>
                            <option value="in_use">in_use</option>
                            <option value="maintenance">maintenance</option>
                            <option value="retired">retired</option>
                        </select>
                    </div>
                </SectionCard>

                <div className="flex justify-end">
                    <button
                        type="submit"
                        className="rounded-2xl border border-[var(--color-accent)] bg-[var(--color-accent)] px-4 py-3 text-sm font-semibold text-white"
                    >
                        Simpan Asset
                    </button>
                </div>
            </form>
        </AppShell>
    );
}
