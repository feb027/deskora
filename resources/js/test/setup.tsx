import '@testing-library/jest-dom/vitest';
import { cleanup } from '@testing-library/react';
import { afterEach, vi } from 'vitest';
import type { ReactNode } from 'react';

type InertiaProps = Record<string, unknown>;
type InertiaFormData = Record<string, unknown>;

const defaultProps = {
    auth: {
        user: {
            id: 1,
            name: 'Deskora User',
            email: 'user@example.test',
        },
        roles: ['admin'],
        permissions: ['*'],
    },
};

let currentProps: InertiaProps = defaultProps;
let currentUrl = '/dashboard';

vi.mock('@inertiajs/react', async () => {
    const actual = await vi.importActual<typeof import('@inertiajs/react')>('@inertiajs/react');

    return {
        ...actual,
        Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
        Link: ({
            children,
            href,
            ...rest
        }: {
            children?: ReactNode;
            href: string;
        }) => (
            <a href={href} {...rest}>
                {children}
            </a>
        ),
        usePage: () => ({ props: currentProps, url: currentUrl }),
        useForm: <T extends InertiaFormData>(data: T) => ({
            data,
            setData: vi.fn(),
            post: vi.fn(),
            patch: vi.fn(),
            put: vi.fn(),
            delete: vi.fn(),
            processing: false,
            errors: {},
        }),
    };
});

afterEach(() => {
    cleanup();
    currentProps = defaultProps;
    currentUrl = '/dashboard';
});

Object.defineProperty(window, 'matchMedia', {
    writable: true,
    value: vi.fn().mockImplementation((query: string) => ({
        matches: false,
        media: query,
        onchange: null,
        addListener: vi.fn(),
        removeListener: vi.fn(),
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
        dispatchEvent: vi.fn(),
    })),
});

globalThis.route = ((name: string, params?: unknown) =>
    typeof params === 'undefined' ? `/${name}` : `/${name}/${String(params)}`) as typeof route;

export function setInertiaProps(props: InertiaProps) {
    currentProps = {
        ...defaultProps,
        ...props,
    };
}

export function setInertiaUrl(url: string) {
    currentUrl = url;
}
