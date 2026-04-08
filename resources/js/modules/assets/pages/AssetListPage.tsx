import { AppShell } from '@/modules/shared/components/AppShell';
import { AssetSummary } from '@/modules/shared/types/domain';
import { summarizeActiveAssignment } from '@/modules/assets/api/assetsApi';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

type AssetListProps = {
    assets: AssetSummary[];
    filters?: {
        status?: string | null;
        category?: string | null;
        search?: string | null;
    };
};

export default function AssetListPage() {
    const { assets } = usePage<PageProps<AssetListProps>>().props;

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
        <AppShell title="Assets" subtitle="Inventory and assignment visibility">
            <Head title="Assets" />

            <div className="mb-5 overflow-hidden rounded-xl border border-slate-800 bg-slate-900/70">
                <table className="min-w-full divide-y divide-slate-800 text-sm">
                    <thead className="bg-slate-900/90 text-xs uppercase tracking-[0.16em] text-slate-400">
                        <tr>
                            <th className="px-4 py-3 text-left">Tag</th>
                            <th className="px-4 py-3 text-left">Name</th>
                            <th className="px-4 py-3 text-left">Category</th>
                            <th className="px-4 py-3 text-left">Status</th>
                            <th className="px-4 py-3 text-left">Assignment</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-800 text-slate-200">
                        {assets.map((asset) => (
                            <tr key={asset.id} className="transition-colors duration-200 hover:bg-slate-800/50">
                                <td className="px-4 py-3">
                                    <Link
                                        href={route('assets.show', asset.id)}
                                        className="cursor-pointer text-emerald-300 hover:text-emerald-200"
                                    >
                                        {asset.asset_tag}
                                    </Link>
                                </td>
                                <td className="px-4 py-3">{asset.name}</td>
                                <td className="px-4 py-3">{asset.category}</td>
                                <td className="px-4 py-3">{asset.status}</td>
                                <td className="px-4 py-3">{summarizeActiveAssignment(asset)}</td>
                            </tr>
                        ))}
                        {assets.length === 0 ? (
                            <tr>
                                <td colSpan={5} className="px-4 py-8 text-center text-slate-400">
                                    Belum ada asset.
                                </td>
                            </tr>
                        ) : null}
                    </tbody>
                </table>
            </div>

            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(route('assets.store'));
                }}
                className="grid gap-3 rounded-xl border border-slate-800 bg-slate-900/70 p-5 md:grid-cols-2"
            >
                <h2 className="md:col-span-2 text-sm font-semibold uppercase tracking-[0.14em] text-slate-300">Create Asset</h2>
                <input
                    value={form.data.asset_tag}
                    onChange={(event) => form.setData('asset_tag', event.currentTarget.value)}
                    placeholder="Asset tag"
                    className="rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                />
                <input
                    value={form.data.name}
                    onChange={(event) => form.setData('name', event.currentTarget.value)}
                    placeholder="Name"
                    className="rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                />
                <input
                    value={form.data.category}
                    onChange={(event) => form.setData('category', event.currentTarget.value)}
                    placeholder="Category"
                    className="rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                />
                <input
                    value={form.data.serial_number}
                    onChange={(event) => form.setData('serial_number', event.currentTarget.value)}
                    placeholder="Serial number"
                    className="rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-100"
                />
                <button
                    type="submit"
                    className="md:col-span-2 rounded-md border border-emerald-500/70 bg-emerald-500/10 px-3 py-2 text-sm font-medium text-emerald-200 transition-colors duration-200 hover:bg-emerald-500/20"
                >
                    Save Asset
                </button>
            </form>
        </AppShell>
    );
}
