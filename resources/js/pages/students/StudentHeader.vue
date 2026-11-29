<template>
    <div
        class="flex flex-col gap-4 rounded-2xl border border-gray-200 bg-white/80 p-4 shadow-sm backdrop-blur sm:flex-row sm:items-center sm:gap-6 sm:p-6"
    >
        <div
            class="flex h-16 w-16 shrink-0 items-center justify-center self-center rounded-full bg-gradient-to-br from-sky-500 to-indigo-500 text-lg font-semibold text-white shadow sm:h-24 sm:w-24 sm:self-auto sm:text-2xl"
        >
            {{ initials }}
        </div>
        <div class="min-w-0 flex-1">
            <h1
                class="text-xl font-semibold tracking-tight break-words text-gray-900 sm:text-2xl"
            >
                {{ student?.person?.name ?? '—' }}
            </h1>
            <div
                class="mt-2 flex flex-col gap-1 text-sm text-gray-500 sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-6 sm:gap-y-1"
            >
                <span>
                    <strong class="font-medium text-gray-700">
                        Período:
                    </strong>
                    {{ currentPeriodLabel }}
                </span>
                <span>
                    <strong class="font-medium text-gray-700">
                        Registro:
                    </strong>
                    {{ student?.registration ?? '—' }}
                </span>
            </div>
        </div>
        <div
            class="relative flex w-full flex-col gap-2 sm:ml-auto sm:w-auto sm:flex-row sm:items-center"
        >
            <span
                v-if="can('students.personal-page.updateHeaderData')"
                class="inline-flex"
                :class="ctx.isInactive.value ? 'cursor-not-allowed' : ''"
                :title="ctx.isInactive.value ? 'Aluno inativo: edição indisponível' : undefined"
            >
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="ctx.isInactive.value"
                    class="w-full cursor-pointer disabled:pointer-events-none disabled:opacity-50 sm:w-auto"
                    @click="openEditAcademicDataModal"
                >
                    <Pencil class="mr-2 h-4 w-4" /> Editar dados acadêmicos
                </Button>
            </span>
            <div class="relative w-full sm:w-auto">
                <button
                    type="button"
                    @click="toggleContact"
                    class="flex w-full items-center justify-between justify-center gap-2 self-center rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 sm:w-auto sm:justify-center"
                >
                    <span>Contato</span>
                    <ChevronDown
                        class="h-4 w-4 transition"
                        :class="contactOpen ? 'rotate-180' : ''"
                    />
                </button>
                <div
                    v-if="contactOpen"
                    class="absolute right-0 z-20 mt-2 w-full overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg sm:w-48"
                >
                    <a
                        v-if="email"
                        :href="`mailto:${email}`"
                        target="_blank"
                        class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50"
                    >
                        <MailPlus class="h-4 w-4" /> Enviar email
                    </a>
                    <a
                        v-if="whatsappLink"
                        :href="whatsappLink"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50"
                    >
                        <PhoneCall class="h-4 w-4" /> WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { formatPeriodLabel } from '@/src/utils/formatters';
import { Button } from '@/components/ui/button';
import {
    type StudentTabContext,
    StudentTabContextKey,
} from '@/keys/students/studentKeys';
import { usePage } from '@inertiajs/vue3';
import { ChevronDown, MailPlus, Pencil, PhoneCall } from 'lucide-vue-next';
import { computed, inject, ref } from 'vue';

const page = usePage();

const ctx = inject(StudentTabContextKey) as StudentTabContext | undefined;

const can = (permission: string) => {
    return page.props.auth.permissions.includes(permission);
};

if (!ctx) {
    throw new Error(
        'StudentHeader must be used inside a StudentTab (provide StudentTabContextKey).',
    );
}

const student = ctx.student;
const { academicDataEditModalOpen } = ctx;
const contactOpen = ref(false);

function toggleContact() {
    contactOpen.value = !contactOpen.value;
}

const email = computed(() => student?.value?.user?.email ?? null);

const whatsappLink = computed(() => {
    const phone = student?.value?.person?.phone;
    if (!phone) return null;

    const clean = phone.replace(/\D/g, '');

    const withDDI = clean.startsWith('55') ? clean : `55${clean}`;

    return `https://wa.me/${withDDI}`;
});

function openEditAcademicDataModal() {
    academicDataEditModalOpen.value = true;
}
const initials = computed(() => {
    const name = student?.value?.person?.name?.trim();
    if (!name) return '?';
    const parts = name.split(/\s+/);
    return parts.length >= 2
        ? `${parts[0][0]}${parts.at(-1)?.[0]}`.toUpperCase()
        : name[0].toUpperCase();
});

const currentPeriodLabel = computed(() => {
    const periods = student?.value?.periods ?? [];
    const withPivot = periods as Array<{
        pivot?: { is_current?: boolean };
        academic_year: number;
        semester: number;
        calendar_year: number;
    }>;
    const current = withPivot.find((p) => p.pivot?.is_current) ?? periods[0];

    if (!current) return '—';

    return formatPeriodLabel(current);
});
</script>
