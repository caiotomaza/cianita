import { onMounted, onUnmounted, ref } from 'vue';
import { loadTheme, normalizeTheme, resolveTheme, saveTheme, themeKey } from '../features/preferences/theme-preference';

export function useTheme(accountId: string) {
    let storage: Storage | null = null;
    try { storage = window.localStorage; } catch { /* preferência efêmera */ }
    const media = window.matchMedia('(prefers-color-scheme: dark)');
    const preference = ref(loadTheme(storage, accountId));
    const persistenceAvailable = ref(storage !== null && themeKey(accountId) !== null && saveTheme(storage, accountId, preference.value));
    function apply() {
        document.documentElement.dataset.theme = resolveTheme(preference.value, media.matches);
    }
    function setPreference(value: string) {
        preference.value = normalizeTheme(value);
        persistenceAvailable.value = saveTheme(storage, accountId, preference.value);
        apply();
    }
    // Aplicar a preferência durante setup, antes do primeiro render Vue.
    apply();
    onMounted(() => {
        apply();
        media.addEventListener('change', apply);
    });
    onUnmounted(() => media.removeEventListener('change', apply));
    return { preference, persistenceAvailable, setPreference };
}
