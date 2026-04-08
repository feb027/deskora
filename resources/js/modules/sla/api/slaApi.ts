export type SlaMetrics = {
    active: number;
    paused: number;
    breached: number;
    completed: number;
};

export type SlaBreachRow = {
    id: number;
    ticket_id: number;
    state: string;
    started_at?: string | null;
    resolution_due_at?: string | null;
    breached_resolution_at?: string | null;
    completed_at?: string | null;
};

export async function fetchSlaMetrics(): Promise<SlaMetrics> {
    const response = await fetch('/api/sla/metrics', {
        headers: { Accept: 'application/json' },
    });

    if (!response.ok) {
        throw new Error(`Failed to fetch SLA metrics: ${response.status}`);
    }

    const data = (await response.json()) as { metrics: SlaMetrics };

    return data.metrics;
}

export async function fetchSlaBreaches(): Promise<SlaBreachRow[]> {
    const response = await fetch('/api/sla/breaches', {
        headers: { Accept: 'application/json' },
    });

    if (!response.ok) {
        throw new Error(`Failed to fetch SLA breaches: ${response.status}`);
    }

    const data = (await response.json()) as { breaches: SlaBreachRow[] };

    return data.breaches;
}
