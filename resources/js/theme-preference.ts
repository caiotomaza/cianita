export type ThemePreference = 'system' | 'light' | 'dark';
type PreferenceStorage = Pick<Storage, 'getItem' | 'setItem'>;

export function normalizeTheme(value: unknown): ThemePreference {
    return value === 'light' || value === 'dark' ? value : 'system';
}

export function themeKey(accountId: string): string | null {
    return /^[1-9][0-9]*$/.test(accountId) ? 'cianita.theme.v1.' + accountId : null;
}

export function loadTheme(storage: PreferenceStorage | null, accountId: string): ThemePreference {
    const key = themeKey(accountId);
    try {
        return key && storage ? normalizeTheme(storage.getItem(key)) : 'system';
    } catch {
        return 'system';
    }
}

export function saveTheme(storage: PreferenceStorage | null, accountId: string, theme: ThemePreference): boolean {
    const key = themeKey(accountId);
    if (!key || !storage) return false;
    try {
        storage.setItem(key, normalizeTheme(theme));
        return true;
    } catch {
        return false;
    }
}

export function resolveTheme(preference: ThemePreference, systemDark: boolean): 'light' | 'dark' {
    return preference === 'system' ? (systemDark ? 'dark' : 'light') : preference;
}
