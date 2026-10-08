
<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import type { ReceptionistDashboardAppointment } from '@/types/dashboards/receptionist/dashboard';
import { Calendar, CalendarCheck, Check, CheckCircle2, Clock3, Ellipsis, UserX, XCircle } from 'lucide-vue-next';

const props = defineProps<{
    params: {
        data: ReceptionistDashboardAppointment;
        onChangeStatus?: (
            appointment: ReceptionistDashboardAppointment,
            status: string,
        ) => void;
    };
}>();

const appointment = props.params.data;

const isOpen = ref(false);

const buttonRef = ref<HTMLElement | null>(null);

const menuStyle = ref({
    top: '0px',
    left: '0px',
});

const statuses = [
    {
        value: 'scheduled',
        label: 'Agendado',
        icon: Calendar,
        iconClass: 'text-sky-600',
    },
    {
        value: 'confirmed',
        label: 'Confirmado',
        icon: Check,
        iconClass: 'text-green-600',
    },
    {
        value: 'waiting',
        label: 'Aguardando',
        icon: Clock3,
        iconClass: 'text-amber-600',
    },
    {
        value: 'completed',
        label: 'Concluído',
        icon: CheckCircle2,
        iconClass: 'text-teal-600',
    },
    {
        value: 'canceled',
        label: 'Cancelado',
        icon: XCircle,
        iconClass: 'text-red-600',
    },
    {
        value: 'no_show',
        label: 'Não compareceu',
        icon: UserX,
        iconClass: 'text-slate-600',
    },
    {
        value: 'rescheduled',
        label: 'Remarcado',
        icon: CalendarCheck,
        iconClass: 'text-amber-600',
    },
];

async function toggleMenu() {
    isOpen.value = !isOpen.value;

    if (!isOpen.value) {
        return;
    }

    await nextTick();

    if (!buttonRef.value) {
        return;
    }

    const rect = buttonRef.value.getBoundingClientRect();

    menuStyle.value = {
        top: `${rect.bottom + 4}px`,
        left: `${rect.right - 192}px`,
    };
}

function closeMenu() {
    isOpen.value = false;
}

function handleClickOutside(event: MouseEvent) {
    if (!isOpen.value) {
        return;
    }

    const target = event.target as Node;

    if (buttonRef.value?.contains(target)) {
        return;
    }

    const menu = document.querySelector(
        '[data-receptionist-appointment-actions-menu]',
    );

    if (menu?.contains(target)) {
        return;
    }

    closeMenu();
}

function changeStatus(status: string) {
    if (status === appointment.status) {
        return;
    }

    closeMenu();

    props.params.onChangeStatus?.(appointment, status);
}

function handleScroll() {
    if (isOpen.value) {
        closeMenu();
    }
}

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
    document.addEventListener('scroll', handleScroll, true);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleClickOutside);
    document.removeEventListener('scroll', handleScroll, true);
});
</script>

<template>
    <div class="flex h-full items-center justify-center">
        <button
            ref="buttonRef"
            type="button"
            class="rounded-md p-1.5 text-gray-500 transition-colors"
            @click.stop="toggleMenu"
        >
            <Ellipsis :size="18" />
        </button>
    </div>

    <Teleport to="body">
        <div
            v-if="isOpen"
            data-receptionist-appointment-actions-menu
            class="fixed z-[99999] w-48 rounded-lg border border-gray-200 bg-white p-1 shadow-xl"
            :style="menuStyle"
            @click.stop
        >
            <button
                v-for="status in statuses"
                :key="status.value"
                type="button"
                :disabled="status.value === appointment.status"
                class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left text-sm text-gray-700 hover:bg-gray-100 disabled:cursor-default disabled:bg-gray-50 disabled:text-gray-400"
                @click="changeStatus(status.value)"
            >
                <component
                    :is="status.icon"
                    :size="16"
                    :class="status.iconClass"
                />

                <span>{{ status.label }}</span>
            </button>
        </div>
    </Teleport>
</template>
