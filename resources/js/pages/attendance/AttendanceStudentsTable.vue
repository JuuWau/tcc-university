<script setup lang="ts">
import AppMultiselect from '@/components/AppMultiselect.vue';
import { Button } from '@/components/ui/button';
import { useAttendance } from '@/composables/attendance/useAttendance';
import { AttendanceKey } from '@/keys/attendance/attendanceKeys';
import { formatDateTimeBr } from '@/src/utils/formatters';
import type { AttendanceSession } from '@/types/attendance/attendance';
import { Switch } from '@headlessui/vue';
import { useTimestamp } from '@vueuse/core';
import axios from 'axios';
import { CalendarClock, ClipboardCheck, X } from 'lucide-vue-next';
import { computed, inject, ref, watch } from 'vue';
import { toast } from 'vue3-toastify';
import AttendanceReopeningModal from './components/AttendanceReopeningModal.vue';

defineProps<{ reopeningReasons: Record<string, string> }>();

const context = inject(AttendanceKey);

if (!context) {
    throw new Error('AttendanceKey não encontrado.');
}

const attendance = context;
const attendanceApi = useAttendance();

const selectedDateInfo = computed(() =>
    attendance.dates.value.find(
        (date) => date.id === attendance.selectedDate.value,
    ),
);

const session = ref<AttendanceSession | null>(null);
const loadingSession = ref(false);
const saving = ref(false);
const stale = ref(false);
const sessionError = ref(false);
const showReopeningModal = ref(false);
const now = useTimestamp({ interval: 1000 });
let sessionRequest = 0;

const expiredOnScreen = computed(() => {
    const reopening = session.value?.reopening;
    return (
        reopening?.status === 'approved' &&
        reopening.expires_at !== null &&
        Date.parse(reopening.expires_at) <= now.value
    );
});
const canEditAttendance = computed(
    () => session.value?.editable && !expiredOnScreen.value && !stale.value,
);
const students = computed(() => session.value?.students ?? []);
const reopeningNotice = computed(() => {
    const reopening = session.value?.reopening;

    if (expiredOnScreen.value || reopening?.status === 'expired')
        return 'O prazo da reabertura terminou.';
    if (reopening?.status === 'pending')
        return 'Solicitação aguardando análise.';
    if (reopening?.status === 'rejected')
        return 'A solicitação de reabertura foi recusada.';
    if (reopening?.status === 'approved')
        return `Chamada liberada até ${formatDateTimeBr(reopening.expires_at)}.`;

    return session.value && !session.value.editable
        ? 'Chamada disponível para consulta.'
        : '';
});

const hasSelectedDate = computed(() => !!attendance.selectedDate.value);

const periodOptions = computed(() =>
    attendance.periods.value.map((period) => ({
        value: period.id,
        label: period.label,
    })),
);

const dateOptions = computed(() =>
    attendance.dates.value.map((date) => ({
        value: date.id,
        label: date.label,
    })),
);

watch(
    () => attendance.selectedPeriodId.value,
    async (periodId, previousPeriodId, onCleanup) => {
        const keepInitialSlot =
            previousPeriodId === undefined &&
            periodId !== null &&
            attendance.initialSlotId.value !== null;

        if (!keepInitialSlot) {
            attendance.selectedDate.value = null;
        }

        attendance.dates.value = [];
        if (!periodId) return;

        const request = new AbortController();
        onCleanup(() => request.abort());

        try {
            const dates = await attendanceApi.loadDates(
                attendance.clinic.value.clinic_id,
                periodId,
                request.signal,
            );
            if (request.signal.aborted) return;

            attendance.dates.value = dates;

            if (
                keepInitialSlot &&
                dates.some((date) => date.id === attendance.initialSlotId.value)
            ) {
                attendance.selectedDate.value = attendance.initialSlotId.value;
            }
        } catch {
            if (!request.signal.aborted)
                toast.error('Não foi possível carregar as sessões.');
        }
    },
    { immediate: true },
);

async function loadSession() {
    const slotId = attendance.selectedDate.value;
    const request = ++sessionRequest;
    session.value = null;
    stale.value = false;
    sessionError.value = false;
    loadingSession.value = slotId !== null;

    if (slotId === null) return;

    try {
        const data = await attendanceApi.loadStudents(slotId);
        if (request === sessionRequest) session.value = data;
    } catch {
        if (request === sessionRequest) sessionError.value = true;
    } finally {
        if (request === sessionRequest) loadingSession.value = false;
    }
}

watch(
    () => attendance.selectedDate.value,
    () => {
        showReopeningModal.value = false;
        void loadSession();
    },
);

function reopeningSubmitted(message: string) {
    showReopeningModal.value = false;
    toast.success(message);
    void loadSession();
}

function clearFilters() {
    attendance.selectedPeriodId.value = null;
    attendance.selectedDate.value = null;
}

async function saveAttendance() {
    const slotId = attendance.selectedDate.value;
    const current = session.value;

    if (!current || slotId === null || !canEditAttendance.value || saving.value)
        return;

    saving.value = true;

    try {
        const response = await attendanceApi.updateAttendance(
            slotId,
            current.revision,
            current.students.map(({ id, attended }) => ({ id, attended })),
        );
        current.revision = response.revision;
        toast.success(response.message);
    } catch (error) {
        const response = axios.isAxiosError(error) ? error.response : null;

        if (response?.status === 409) {
            stale.value = true;
        } else if (response?.status === 403) {
            toast.warning('A edição da chamada deixou de estar disponível.');
            await loadSession();
        } else {
            toast.error(response?.data?.message ?? 'Erro ao salvar presença.');
        }
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-semibold text-gray-900">
                Gerenciamento de Presença dos Estudantes
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                {{ attendance.clinic.value.clinic_name }}
            </p>
        </div>

        <div
            class="mb-6 grid items-end gap-4 rounded-xl border border-gray-200 bg-gray-50 p-4 sm:grid-cols-4"
        >
            <div class="sm:col-span-2">
                <label
                    for="period_id"
                    class="mb-2 block text-sm font-medium text-gray-700"
                >
                    Período
                </label>
                <AppMultiselect
                    id="period_id"
                    v-model="attendance.selectedPeriodId.value"
                    :options="periodOptions"
                    period-search
                    label="label"
                    value-prop="value"
                    :searchable="true"
                    :close-on-select="true"
                    :can-clear="true"
                    :append-to-body="true"
                    :disabled="saving"
                    placeholder="Todos os períodos"
                />
            </div>

            <div>
                <label
                    for="date"
                    class="mb-2 block text-sm font-medium text-gray-700"
                >
                    Data e horário
                </label>
                <AppMultiselect
                    id="date"
                    v-model="attendance.selectedDate.value"
                    :options="dateOptions"
                    label="label"
                    value-prop="value"
                    :searchable="true"
                    :close-on-select="true"
                    :can-clear="true"
                    :append-to-body="true"
                    :disabled="saving"
                    placeholder="Selecione uma sessão"
                />
            </div>

            <div class="flex h-full flex-col justify-end gap-2">
                <Button
                    variant="outline"
                    :disabled="saving"
                    class="flex w-full cursor-pointer items-center justify-center gap-2"
                    @click="clearFilters"
                >
                    <X class="h-4 w-4" />
                    Limpar
                </Button>
            </div>
        </div>

        <div
            v-if="stale || sessionError"
            role="alert"
            class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-orange-200 bg-orange-50 p-3 text-sm text-orange-700"
        >
            {{
                stale
                    ? 'A chamada foi alterada. Recarregue os registros antes de salvar.'
                    : 'Não foi possível carregar a chamada.'
            }}
            <Button
                type="button"
                variant="outline"
                size="sm"
                @click="loadSession"
                >Recarregar chamada</Button
            >
        </div>

        <div
            v-if="reopeningNotice"
            class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-gray-50 p-3 text-sm text-gray-700"
        >
            <p role="status">{{ reopeningNotice }}</p>
            <Button
                v-if="session?.can_request_reopening"
                type="button"
                variant="outline"
                class="cursor-pointer"
                @click="showReopeningModal = true"
            >
                <CalendarClock aria-hidden="true" />
                Solicitar reabertura
            </Button>
            <Button
                v-if="
                    session?.reopening?.status === 'pending' || expiredOnScreen
                "
                type="button"
                variant="outline"
                size="sm"
                @click="loadSession"
            >
                Atualizar situação
            </Button>
        </div>

        <AttendanceReopeningModal
            v-if="
                showReopeningModal &&
                selectedDateInfo &&
                session?.can_request_reopening
            "
            :key="selectedDateInfo.id"
            :slot-id="selectedDateInfo.id"
            :session-label="selectedDateInfo.label"
            :reasons="reopeningReasons"
            @close="showReopeningModal = false"
            @submitted="reopeningSubmitted"
        />

        <div
            v-if="!students.length && !sessionError"
            class="rounded border border-dashed border-gray-300 bg-gray-50 p-6 text-center text-sm text-gray-600"
            role="status"
        >
            {{
                loadingSession
                    ? 'Carregando chamada…'
                    : hasSelectedDate
                      ? 'Nenhum aluno inscrito nesta sessão.'
                      : 'Selecione um período e uma sessão para visualizar os alunos.'
            }}
        </div>

        <div
            v-if="students.length"
            class="overflow-hidden rounded-lg border border-gray-200"
        >
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th
                            class="px-4 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                        >
                            RA
                        </th>

                        <th
                            class="px-4 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                        >
                            Aluno
                        </th>

                        <th
                            class="px-4 py-3 text-center text-xs font-medium tracking-wider text-gray-500 uppercase"
                        >
                            Compareceu
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200 bg-white">
                    <tr v-for="student in students" :key="student.id">
                        <td class="px-4 py-3">
                            <div class="text-sm text-gray-500">
                                {{ student.registration }}
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">
                                {{ student.name }}
                            </div>
                        </td>

                        <td class="px-4 py-3 text-center">
                            <Switch
                                v-model="student.attended"
                                :disabled="!canEditAttendance || saving"
                                :aria-label="`Presença de ${student.name}`"
                                :class="[
                                    student.attended
                                        ? 'bg-sky-600'
                                        : 'bg-gray-300',
                                    !canEditAttendance
                                        ? 'cursor-not-allowed opacity-50'
                                        : 'cursor-pointer',
                                    'relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition',
                                ]"
                            >
                                <span
                                    :class="[
                                        student.attended
                                            ? 'translate-x-6'
                                            : 'translate-x-1',
                                        'inline-block h-4 w-4 transform rounded-full bg-white transition',
                                    ]"
                                />
                            </Switch>
                        </td>
                    </tr>
                </tbody>
            </table>

            <div
                class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 bg-gray-50 p-4"
            >
                <p v-if="canEditAttendance" class="text-sm text-gray-600">
                    Ao salvar, alunos sem presença marcada recebem falta.
                </p>
                <Button
                    :disabled="!canEditAttendance || saving"
                    class="ml-auto inline-flex cursor-pointer items-center gap-2 rounded-lg bg-sky-600 px-5 py-2.5 font-semibold text-white shadow-sm transition-all hover:bg-sky-700 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                    @click="saveAttendance"
                >
                    <ClipboardCheck class="h-4 w-4" />
                    Salvar presença
                </Button>
            </div>
        </div>
    </div>
</template>
