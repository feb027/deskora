export type ThemePreference = 'light' | 'dark' | 'system';

const STORAGE_KEY = 'deskora-theme';
const SYSTEM_MEDIA_QUERY = '(prefers-color-scheme: dark)';

let removeSystemThemeListener: (() => void) | null = null;

export function resolveThemePreference(preference: ThemePreference, prefersDark: boolean) {
    if (preference === 'system') {
        return prefersDark ? 'dark' : 'light';
    }

    return preference;
}

export function readThemePreference(): ThemePreference {
    if (typeof window === 'undefined') {
        return 'system';
    }

    const stored = window.localStorage.getItem(STORAGE_KEY);
    if (stored === 'light' || stored === 'dark' || stored === 'system') {
        return stored;
    }

    return 'system';
}

function writeResolvedTheme(resolved: 'light' | 'dark') {
    document.documentElement.dataset.theme = resolved;
    document.documentElement.classList.toggle('dark', resolved === 'dark');
}

export function applyThemePreference(preference: ThemePreference) {
    if (typeof window === 'undefined') {
        return preference === 'system' ? 'light' : preference;
    }

    const prefersDark = window.matchMedia(SYSTEM_MEDIA_QUERY).matches;
    const resolved = resolveThemePreference(preference, prefersDark);

    writeResolvedTheme(resolved);
    window.localStorage.setItem(STORAGE_KEY, preference);

    return resolved;
}

export function syncThemePreference(preference: ThemePreference) {
    if (typeof window === 'undefined') {
        return () => undefined;
    }

    removeSystemThemeListener?.();
    removeSystemThemeListener = null;

    applyThemePreference(preference);

    if (preference !== 'system') {
        return () => undefined;
    }

    const mediaQuery = window.matchMedia(SYSTEM_MEDIA_QUERY) as MediaQueryList & {
        addListener?: (listener: (event: MediaQueryListEvent | { matches: boolean }) => void) => void;
        removeListener?: (listener: (event: MediaQueryListEvent | { matches: boolean }) => void) => void;
    };
    const handleChange = (event: MediaQueryListEvent | { matches: boolean }) => {
        writeResolvedTheme(resolveThemePreference('system', event.matches));
    };

    if (typeof mediaQuery.addEventListener === 'function') {
        mediaQuery.addEventListener('change', handleChange);
        removeSystemThemeListener = () => mediaQuery.removeEventListener('change', handleChange);
    } else if (mediaQuery.addListener && mediaQuery.removeListener) {
        mediaQuery.addListener(handleChange);
        removeSystemThemeListener = () => mediaQuery.removeListener?.(handleChange);
    }

    return () => {
        removeSystemThemeListener?.();
        removeSystemThemeListener = null;
    };
}
