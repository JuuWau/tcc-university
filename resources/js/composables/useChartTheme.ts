import { useTheme } from '@/composables/useTheme';
import { computed } from 'vue';

export function useChartTheme() {
    const { isDark } = useTheme();

    return computed(() => {
        const palette = isDark.value
            ? getComputedStyle(document.documentElement)
            : undefined;

        const color =
            palette?.getPropertyValue('--muted-foreground').trim() || '#666';
        const borderColor =
            palette?.getPropertyValue('--border').trim() ||
            'rgba(0, 0, 0, 0.1)';
        const axis = {
            ticks: { color },
            grid: { color: borderColor },
            border: { color: borderColor },
        };

        return {
            color,
            surface: palette?.getPropertyValue('--card').trim() || '#fff',
            scales: {
                x: axis,
                y: {
                    ...axis,
                    beginAtZero: true,
                    ticks: { color, precision: 0 },
                },
            },
        };
    });
}
