export type AuthSession = {
    user: {
        id: number;
        name: string;
        email: string;
        roles: string[];
        permissions: string[];
    };
};

export async function loadAuthSession(): Promise<AuthSession> {
    const response = await fetch('/api/session', {
        headers: {
            Accept: 'application/json',
        },
    });

    if (!response.ok) {
        throw new Error(`Failed to load auth session: ${response.status}`);
    }

    return (await response.json()) as AuthSession;
}
