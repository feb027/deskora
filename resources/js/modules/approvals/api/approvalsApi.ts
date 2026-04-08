import { ApprovalSummary } from '@/modules/shared/types/domain';

export async function submitApprovalDecision(
    approvalId: number,
    payload: {
        decision: 'approve' | 'reject';
        expected_version: number;
        reason?: string;
    },
): Promise<void> {
    const response = await fetch(`/approvals/${approvalId}/decisions`, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload),
    });

    if (!response.ok) {
        throw new Error(`Approval decision failed: ${response.status}`);
    }
}

export function sortPendingApprovals(rows: ApprovalSummary[]): ApprovalSummary[] {
    return [...rows].sort((a, b) => a.id - b.id);
}
