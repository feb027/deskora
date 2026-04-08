import { TicketActivity, TicketSummary } from '@/modules/shared/types/domain';

type JsonHeaders = {
    Accept: 'application/json';
    'Content-Type': 'application/json';
};

const jsonHeaders: JsonHeaders = {
    Accept: 'application/json',
    'Content-Type': 'application/json',
};

async function parseResponse<T>(response: Response): Promise<T> {
    if (!response.ok) {
        throw new Error(`Ticket API request failed: ${response.status}`);
    }

    return (await response.json()) as T;
}

export async function fetchTickets(): Promise<{ tickets: TicketSummary[] }> {
    const response = await fetch('/tickets', { headers: { Accept: 'application/json' } });

    return parseResponse<{ tickets: TicketSummary[] }>(response);
}

export async function fetchTicketDetail(ticketId: number): Promise<{ ticket: TicketSummary; activities: TicketActivity[] }> {
    const response = await fetch(`/tickets/${ticketId}`, { headers: { Accept: 'application/json' } });

    return parseResponse<{ ticket: TicketSummary; activities: TicketActivity[] }>(response);
}

export async function createTicket(payload: {
    title: string;
    description: string;
    priority: string;
    ticket_type: string;
}): Promise<void> {
    const response = await fetch('/tickets', {
        method: 'POST',
        headers: jsonHeaders,
        body: JSON.stringify(payload),
    });

    if (!response.ok) {
        throw new Error(`Create ticket failed: ${response.status}`);
    }
}

export async function updateTicket(
    ticketId: number,
    payload: {
        title: string;
        description: string;
        priority: string;
        ticket_type: string;
    },
): Promise<void> {
    const response = await fetch(`/tickets/${ticketId}`, {
        method: 'PATCH',
        headers: jsonHeaders,
        body: JSON.stringify(payload),
    });

    if (!response.ok) {
        throw new Error(`Update ticket failed: ${response.status}`);
    }
}

export async function transitionTicket(
    ticketId: number,
    payload: Record<string, unknown>,
): Promise<void> {
    const response = await fetch(`/tickets/${ticketId}/transitions`, {
        method: 'POST',
        headers: jsonHeaders,
        body: JSON.stringify(payload),
    });

    if (!response.ok) {
        throw new Error(`Transition ticket failed: ${response.status}`);
    }
}
