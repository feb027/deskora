import { AssetAssignmentHistory, AssetSummary } from '@/modules/shared/types/domain';

export async function assignAssetToUser(assetId: number, assigned_to_user_id: number): Promise<void> {
    const response = await fetch(`/assets/${assetId}/assign-user`, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ assigned_to_user_id }),
    });

    if (!response.ok) {
        throw new Error(`Assign asset to user failed: ${response.status}`);
    }
}

export async function assignAssetToTicket(assetId: number, assigned_to_ticket_id: number): Promise<void> {
    const response = await fetch(`/assets/${assetId}/assign-ticket`, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ assigned_to_ticket_id }),
    });

    if (!response.ok) {
        throw new Error(`Assign asset to ticket failed: ${response.status}`);
    }
}

export async function unassignAsset(assetId: number): Promise<void> {
    const response = await fetch(`/assets/${assetId}/unassign`, {
        method: 'POST',
        headers: { Accept: 'application/json' },
    });

    if (!response.ok) {
        throw new Error(`Unassign asset failed: ${response.status}`);
    }
}

export async function updateAssetStatus(assetId: number, status: string): Promise<void> {
    const response = await fetch(`/assets/${assetId}/status`, {
        method: 'PATCH',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ status }),
    });

    if (!response.ok) {
        throw new Error(`Update asset status failed: ${response.status}`);
    }
}

export function summarizeActiveAssignment(asset: AssetSummary): string {
    if (!asset.active_assignment) {
        return 'Unassigned';
    }

    if (asset.active_assignment.assigned_to_user) {
        return `User: ${asset.active_assignment.assigned_to_user.name}`;
    }

    if (asset.active_assignment.assigned_to_ticket) {
        return `Ticket: ${asset.active_assignment.assigned_to_ticket.ticket_number}`;
    }

    return 'Assigned';
}

export function summarizeHistoryRow(row: AssetAssignmentHistory): string {
    if (row.assigned_to_user) {
        return `User ${row.assigned_to_user.name}`;
    }

    if (row.assigned_to_ticket) {
        return `Ticket ${row.assigned_to_ticket.ticket_number}`;
    }

    return 'Unknown target';
}
