<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { useTheme } from '@/composables/useTheme';
import { Moon, Sun } from 'lucide-vue-next';
import { computed } from 'vue';

const { isDark, toggleTheme } = useTheme();
const label = computed(() =>
    isDark.value ? 'Ativar modo claro' : 'Ativar modo escuro',
);
</script>

<template>
    <Button
        type="button"
        variant="ghost"
        size="icon"
        class="cursor-pointer"
        :aria-label="label"
        :title="label"
        @click="toggleTheme"
    >
        <Sun v-if="isDark" aria-hidden="true" />
        <Moon v-else aria-hidden="true" />
    </Button>
</template>
