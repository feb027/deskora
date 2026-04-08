import { Head, usePage } from '@inertiajs/react';
import { sortPendingApprovals } from '@/modules/approvals/api/approvalsApi';
import { ApprovalQueueTable } from '@/modules/approvals/components/ApprovalQueueTable';
import { AppShell } from '@/modules/shared/components/AppShell';
import { PageHeader } from '@/modules/shared/components/PageHeader';
import { ApprovalSummary } from '@/modules/shared/types/domain';
import { PageProps } from '@/types';

type PendingProps = {
    approvals: ApprovalSummary[];
};

export default function PendingApprovalsPage() {
    const { approvals } = usePage<PageProps<PendingProps>>().props;
    const rows = sortPendingApprovals(approvals);

    return (
        <AppShell title="Pending Approvals" subtitle="Antrean approval yang perlu keputusan agar alur ticket tetap bergerak.">
            <Head title="Pending Approvals" />

            <PageHeader
                eyebrow="Decision Workspace"
                title="Queue approval"
                description={`Ada ${rows.length} approval yang masih menunggu tindak lanjut saat ini.`}
            />
            <ApprovalQueueTable rows={rows} />
        </AppShell>
    );
}
