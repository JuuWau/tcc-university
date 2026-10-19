<script setup lang="ts">
const UPPER = [
    '18',
    '17',
    '16',
    '15',
    '14',
    '13',
    '12',
    '11',
    '21',
    '22',
    '23',
    '24',
    '25',
    '26',
    '27',
    '28',
];

const LOWER = [
    '48',
    '47',
    '46',
    '45',
    '44',
    '43',
    '42',
    '41',
    '31',
    '32',
    '33',
    '34',
    '35',
    '36',
    '37',
    '38',
];

defineProps<{
    marked: string[];
    selected: string | null;
    noTooth: boolean;
    locked: boolean;
}>();

const emit = defineEmits<{
    select: [tooth: string];
    'toggle-no-tooth': [];
}>();

function toothClass(number: string, marked: string[], selected: string | null) {
    if (selected === number) {
        return 'border-sky-600 bg-sky-600 text-white';
    }

    if (marked.includes(number)) {
        return 'border-sky-600 bg-sky-50 text-sky-800';
    }

    return 'border-gray-300 bg-white text-gray-700 hover:border-sky-400';
}
</script>

<template>
    <div class="space-y-4 rounded-xl border border-gray-200 p-4">
        <div class="flex items-center justify-between text-xs text-gray-400">
            <span>Direita do paciente</span>
            <span>Esquerda do paciente</span>
        </div>

        <div
            v-for="arch in [
                { label: 'Arcada superior', teeth: UPPER },
                { label: 'Arcada inferior', teeth: LOWER },
            ]"
            :key="arch.label"
            class="space-y-2"
        >
            <p class="text-xs font-medium text-gray-400">
                {{ arch.label }}
            </p>

            <div class="overflow-x-auto">
                <div class="flex min-w-max items-end justify-center gap-3">
                    <div class="flex gap-1">
                        <button
                            v-for="number in arch.teeth.slice(0, 8)"
                            :key="number"
                            type="button"
                            class="flex h-11 w-8 items-center justify-center rounded-t-xl rounded-b-lg border text-[10px] font-semibold transition"
                            :class="toothClass(number, marked, selected)"
                            :disabled="locked"
                            @click="emit('select', number)"
                        >
                            {{ number }}
                        </button>
                    </div>

                    <div class="h-11 w-px bg-gray-300" />

                    <div class="flex gap-1">
                        <button
                            v-for="number in arch.teeth.slice(8)"
                            :key="number"
                            type="button"
                            class="flex h-11 w-8 items-center justify-center rounded-t-xl rounded-b-lg border text-[10px] font-semibold transition"
                            :class="toothClass(number, marked, selected)"
                            :disabled="locked"
                            @click="emit('select', number)"
                        >
                            {{ number }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <button
            v-if="!locked"
            type="button"
            class="rounded-full border px-3 py-1 text-sm font-medium transition"
            :class="
                noTooth
                    ? 'border-sky-600 bg-sky-600 text-white'
                    : 'border-gray-300 bg-white text-gray-700 hover:border-sky-400'
            "
            @click="emit('toggle-no-tooth')"
        >
            Geral
        </button>
    </div>
</template>
