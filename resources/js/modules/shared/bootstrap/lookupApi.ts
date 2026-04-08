export type LookupPayload = {
    ticket_priorities: string[];
    ticket_types: string[];
    ticket_statuses: string[];
    asset_statuses: string[];
    export_types: string[];
    export_formats: string[];
};

export async function loadLookups(): Promise<LookupPayload> {
    const response = await fetch('/api/lookups', {
        headers: {
            Accept: 'application/json',
        },
    });

    if (!response.ok) {
        throw new Error(`Failed to load lookups: ${response.status}`);
    }

    return (await response.json()) as LookupPayload;
}
