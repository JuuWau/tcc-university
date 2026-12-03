import { readonly, ref } from 'vue';

const isDark = ref(false);

export function initializeTheme() {
    isDark.value = document.documentElement.classList.contains('dark');
}

export function useTheme() {
    function toggleTheme() {
        const dark = !isDark.value;
        const root = document.documentElement;

        root.classList.toggle('dark', dark);
        root.dataset.agThemeMode = dark ? 'dark-blue' : 'light';
        isDark.value = dark;

        try {
            localStorage.setItem('acadent-theme', dark ? 'dark' : 'light');
        } catch {
            // The theme can still change for the current page.
        }
    }

    return { isDark: readonly(isDark), toggleTheme };
}
