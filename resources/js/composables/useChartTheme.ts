import { ref, onMounted, onUnmounted } from 'vue';

// Returns a reactive `isDark` that reflects what's actually on screen,
// by watching the `dark` class on <html> — which your theme toggle sets.
export function useChartTheme() {
    const isDark = ref(false);

    const sync = () => {
        isDark.value = document.documentElement.classList.contains('dark');
    };

    let observer: MutationObserver | null = null;

    onMounted(() => {
        sync();
        // Re-check whenever the <html> class attribute changes (toggle flips it).
        observer = new MutationObserver(sync);
        observer.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['class'],
        });
    });

    onUnmounted(() => observer?.disconnect());

    return { isDark };
}