export interface UserLite {
    id: number;
    name: string;
    email: string;
}

export interface TicketSummary {
    id: number;
    ticket_number: string;
    title: string;
    description: string;
    ticket_type: string;
    priority: string;
    status: string;
    requester?: UserLite | null;
    assignee?: UserLite | null;
    opened_at?: string | null;
    triaged_at?: string | null;
    resolved_at?: string | null;
    closed_at?: string | null;
    created_at?: string | null;
    updated_at?: string | null;
}

export interface TicketActivity {
    id: number;
    activity_type: string;
    payload: Record<string, unknown> | null;
    actor?: UserLite | null;
    created_at?: string | null;
}

export interface ApprovalDecision {
    id: number;
    level: number;
    decision: string;
    reason?: string | null;
    decider?: UserLite | null;
    decided_at?: string | null;
}

export interface ApprovalSummary {
    id: number;
    ticket_id: number;
    level: number;
    state: string;
    approver_id: number;
    version: number;
    due_at?: string | null;
    ticket?: {
        id: number;
        ticket_number: string;
        title: string;
        priority: string;
        ticket_type: string;
        status: string;
        requester_id: number;
    } | null;
    decisions: ApprovalDecision[];
}

export interface AssetSummary {
    id: number;
    asset_tag: string;
    name: string;
    category: string;
    status: string;
    serial_number?: string | null;
    purchase_date?: string | null;
    warranty_until?: string | null;
    active_assignment?: {
        id: number;
        assigned_to_user?: UserLite | null;
        assigned_to_ticket?: {
            id: number;
            ticket_number: string;
            title: string;
            status: string;
        } | null;
        assigned_at?: string | null;
    } | null;
}

export interface AssetAssignmentHistory {
    id: number;
    assigned_to_user?: UserLite | null;
    assigned_to_ticket?: {
        id: number;
        ticket_number: string;
        title: string;
        status: string;
    } | null;
    assigned_at?: string | null;
    released_at?: string | null;
}

export interface ExportJobSummary {
    id: number;
    export_type: string;
    format: string;
    status: string;
    attempt_count: number;
    error_message?: string | null;
    created_at?: string | null;
    expires_at?: string | null;
}
