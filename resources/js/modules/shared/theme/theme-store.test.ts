import { describe, expect, it } from 'vitest';
import { applyThemePreference, resolveThemePreference, syncThemePreference } from '@/modules/shared/theme/theme-store';
import { vi } from 'vitest';

describe('theme-store', () => {
    it('maps system preference to dark when media query matches', () => {
        expect(resolveThemePreference('system', true)).toBe('dark');
    });

    it('writes the resolved theme to the root dataset', () => {
        document.documentElement.dataset.theme = 'light';

        applyThemePreference('dark');

        expect(document.documentElement.dataset.theme).toBe('dark');
    });

    it('updates the document when system theme changes', () => {
        const listeners: Array<(event: { matches: boolean }) => void> = [];

        Object.defineProperty(window, 'matchMedia', {
            writable: true,
            value: vi.fn().mockImplementation(() => ({
                matches: false,
                media: '(prefers-color-scheme: dark)',
                onchange: null,
                addListener: vi.fn(),
                removeListener: vi.fn(),
                addEventListener: (_: string, listener: (event: { matches: boolean }) => void) => {
                    listeners.push(listener);
                },
                removeEventListener: vi.fn(),
                dispatchEvent: vi.fn(),
            })),
        });

        syncThemePreference('system');
        expect(document.documentElement.dataset.theme).toBe('light');

        listeners[0]?.({ matches: true });
        expect(document.documentElement.dataset.theme).toBe('dark');
    });
});
