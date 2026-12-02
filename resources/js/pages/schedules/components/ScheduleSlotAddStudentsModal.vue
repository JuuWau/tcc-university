<script setup lang="ts">
import AppMultiselect from '@/components/AppMultiselect.vue';
import FormFooter from '@/components/form/FormFooter.vue';
import FormHeader from '@/components/form/FormHeader.vue';
import { ScheduleSlotAddStudentsKey } from '@/keys/schedules/scheduleSlotKeys';
import { LoadingKey } from '@/keys/ui/loadingKey';
import { formatTime } from '@/src/utils/formatters';
import axios from 'axios';
import { X } from 'lucide-vue-next';
import { computed, inject, ref, watch } from 'vue';
import { toast } from 'vue3-toastify';

type StudentOption = {
    label: string;
    value: number;
};

type SlotCapacity = {
    available_slots: number | null;
    students: StudentOption[];
};

const modalState = inject(ScheduleSlotAddStudentsKey);
const loadingState = inject(LoadingKey);

if (!modalState || !loadingState) {
    throw new Error(
        'ScheduleSlotAddStudentsModal precisa estar dentro do provider',
    );
}

const addStudentsModal = modalState;
const loading = loadingState;
const slots = computed(() => addStudentsModal.slots.value);
const firstSlot = computed(() => slots.value[0]);
const slotCapacities = ref<Record<number, SlotCapacity>>({});
const pendingStudents = ref<StudentOption[]>([]);
const selectedStudent = ref<number | null>(null);
const confirmRemoveId = ref<number | null>(null);
const studentOptions = ref<StudentOption[]>([]);
const loadingStudents = ref(false);
const loadingSlotStudents = ref(false);
const removingStudent = ref(false);
const capacityError = ref('');

const capacityLoaded = computed(
    () =>
        slots.value.length > 0 &&
        slots.value.every((slot) => slotCapacities.value[slot.id]),
);

const remainingSeats = computed(() => {
    return Math.min(
        ...Object.values(slotCapacities.value).map((slot) => {
            const limit = slot.available_slots ?? 0;

            if (limit <= 0) return Infinity;

            const enrolledIds = new Set(
                slot.students.map((student) => student.value),
            );
            const pendingCount = pendingStudents.value.filter(
                (student) => !enrolledIds.has(student.value),
            ).length;

            return limit - enrolledIds.size - pendingCount;
        }),
    );
});

const isAtCapacity = computed(() => remainingSeats.value <= 0);
const capacityNotice = computed(() => {
    if (capacityError.value) return capacityError.value;
    if (!isAtCapacity.value) return '';

    return 'Limite de vagas atingido. Remova um aluno para liberar o seletor.';
});
const selectDisabled = computed(
    () =>
        !capacityLoaded.value ||
        loadingSlotStudents.value ||
        loadingStudents.value ||
        loading.value ||
        removingStudent.value ||
        isAtCapacity.value,
);
const saveDisabled = computed(
    () =>
        !capacityLoaded.value ||
        loadingSlotStudents.value ||
        removingStudent.value ||
        !pendingStudents.value.length ||
        remainingSeats.value < 0,
);

const availableStudents = computed(() =>
    studentOptions.value.filter(
        (option) =>
            !pendingStudents.value.some(
                (student) => student.value === option.value,
            ) &&
            !slots.value.every((slot) =>
                slotCapacities.value[slot.id]?.students.some(
                    (student) => student.value === option.value,
                ),
            ),
    ),
);

const displayedStudents = computed(() => {
    const enrolled = firstSlot.value
        ? (slotCapacities.value[firstSlot.value.id]?.students ?? [])
        : [];

    return [
        ...enrolled.filter(
            (student) =>
                !pendingStudents.value.some(
                    (pending) => pending.value === student.value,
                ),
        ),
        ...pendingStudents.value,
    ];
});

watch(
    () => addStudentsModal.isOpen.value,
    async (isOpen) => {
        if (!isOpen || !firstSlot.value) return;

        resetForm();
        await Promise.all([loadStudents(), loadSlotStudents()]);
    },
);

async function loadStudents() {
    const slot = firstSlot.value;
    if (!slot) return;

    try {
        loadingStudents.value = true;
        const { data } = await axios.get<StudentOption[]>('/students/options', {
            params: { period_id: slot.period_id, date: slot.date },
        });

        if (slot === firstSlot.value && addStudentsModal.isOpen.value) {
            studentOptions.value = data;
            const eligibleIds = new Set(data.map((student) => student.value));
            pendingStudents.value = pendingStudents.value.filter((student) =>
                eligibleIds.has(student.value),
            );
        }
    } catch {
        toast.error('Erro ao carregar estudantes');
    } finally {
        loadingStudents.value = false;
    }
}

async function loadSlotStudents() {
    const requestedSlots = slots.value;

    try {
        loadingSlotStudents.value = true;
        const capacities = await Promise.all(
            requestedSlots.map(async (slot) => {
                const { data } = await axios.get<SlotCapacity>(
                    `/schedule-enrollment/slots/${slot.id}/students`,
                    { params: { include_capacity: true } },
                );

                return [slot.id, data] as const;
            }),
        );

        if (requestedSlots === slots.value && addStudentsModal.isOpen.value) {
            slotCapacities.value = Object.fromEntries(capacities);
        }
    } catch {
        if (requestedSlots === slots.value) {
            slotCapacities.value = {};
            toast.error(
                'Erro ao carregar estudantes dos horários selecionados',
            );
        }
    } finally {
        loadingSlotStudents.value = false;
    }
}

function addStudent(studentId: number) {
    if (selectDisabled.value) return;

    const student = availableStudents.value.find(
        (option) => option.value === studentId,
    );
    if (!student) return;

    capacityError.value = '';
    pendingStudents.value.push(student);
    selectedStudent.value = null;
}

function isPending(studentId: number): boolean {
    return pendingStudents.value.some((student) => student.value === studentId);
}

function requestRemoval(studentId: number) {
    if (isPending(studentId)) {
        pendingStudents.value = pendingStudents.value.filter(
            (student) => student.value !== studentId,
        );
        capacityError.value = '';
    } else {
        confirmRemoveId.value = studentId;
    }
}

async function removeStudent(studentId: number) {
    const slot = firstSlot.value;
    if (!slot || removingStudent.value || loading.value) return;

    try {
        removingStudent.value = true;
        await axios.delete(
            `/schedule-enrollment/slots/${slot.id}/students/${studentId}`,
        );

        capacityError.value = '';
        await loadSlotStudents();
        toast.success('Aluno removido com sucesso');
    } catch {
        toast.error('Erro ao remover aluno');
    } finally {
        removingStudent.value = false;
        confirmRemoveId.value = null;
    }
}

function resetForm() {
    slotCapacities.value = {};
    pendingStudents.value = [];
    studentOptions.value = [];
    selectedStudent.value = null;
    confirmRemoveId.value = null;
    capacityError.value = '';
}

function close() {
    addStudentsModal.isOpen.value = false;
    resetForm();
}

async function submit() {
    if (saveDisabled.value || loading.value) return;

    try {
        loading.value = true;
        await axios.post('/schedule-enrollment/enroll', {
            schedule_slot_ids: slots.value.map((slot) => slot.id),
            student_ids: pendingStudents.value.map((student) => student.value),
        });

        toast.success('Estudantes adicionados com sucesso');
        close();
    } catch (error) {
        const response = axios.isAxiosError(error)
            ? error.response?.data
            : undefined;

        if (response?.errors?.capacity) {
            capacityError.value = response.message;
            await loadSlotStudents();
        } else {
            toast.error(response?.message ?? 'Erro ao adicionar estudantes');

            if (response?.errors?.period && addStudentsModal.isOpen.value) {
                await loadStudents();
            }
        }
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div
        v-if="addStudentsModal.isOpen.value"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
    >
        <div
            class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-lg bg-white shadow-xl"
        >
            <FormHeader
                title="Adicionar estudantes"
                subtitle="Vincule estudantes aos dias selecionados."
            />

            <div class="min-h-0 flex-1 overflow-y-auto px-6">
                <div class="space-y-5 py-5">
                    <div
                        v-if="firstSlot"
                        class="rounded-lg border border-gray-200 bg-gray-50 p-4"
                    >
                        <div
                            class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2"
                        >
                            <div>
                                <p class="text-xs text-gray-500">Período</p>
                                <p class="font-medium text-gray-800">
                                    {{ firstSlot.period_label }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Horário</p>
                                <p class="font-medium text-gray-800">
                                    {{ formatTime(firstSlot.start_time) }} às
                                    {{ formatTime(firstSlot.end_time) }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                        <div>
                            <p
                                v-if="capacityNotice"
                                id="schedule-capacity-notice"
                                role="status"
                                class="mb-2 rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900"
                            >
                                {{ capacityNotice }}
                            </p>
                            <AppMultiselect
                                v-model="selectedStudent"
                                :options="isAtCapacity ? [] : availableStudents"
                                field-label="Buscar estudantes"
                                label="label"
                                value-prop="value"
                                track-by="value"
                                :searchable="true"
                                :loading="loadingStudents"
                                :disabled="selectDisabled"
                                :close-on-select="true"
                                :aria="
                                    capacityNotice
                                        ? {
                                              'aria-describedby':
                                                  'schedule-capacity-notice',
                                          }
                                        : undefined
                                "
                                :can-clear="true"
                                :append-to-body="true"
                                placeholder="Buscar estudante"
                                @select="addStudent"
                            />
                            <p
                                v-if="
                                    !selectDisabled && !availableStudents.length
                                "
                                class="mt-2 text-sm text-gray-500"
                            >
                                Nenhum estudante disponível neste período.
                            </p>
                        </div>
                        <div>
                            <div class="mb-2 flex items-center justify-between">
                                <label
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    {{
                                        slots.length > 1
                                            ? 'Estudantes do primeiro horário e novas seleções'
                                            : 'Estudantes do horário'
                                    }}
                                </label>
                                <span
                                    class="inline-flex min-w-6 items-center justify-center rounded-full bg-sky-100 px-2 py-1 text-xs font-medium text-sky-700"
                                >
                                    {{ displayedStudents.length }}
                                </span>
                            </div>
                            <div
                                class="max-h-64 min-h-50 overflow-y-auto rounded-lg border border-gray-200 bg-gray-50 p-3"
                            >
                                <div
                                    v-for="student in displayedStudents"
                                    :key="student.value"
                                    class="mb-2 flex items-center justify-between rounded-lg border border-gray-200 bg-white px-3 py-2.5 shadow-sm last:mb-0"
                                >
                                    <span
                                        class="min-w-0 truncate pr-3 text-sm text-gray-700"
                                    >
                                        {{ student.label }}
                                        <span
                                            v-if="isPending(student.value)"
                                            class="ml-1 text-xs text-sky-700"
                                        >
                                            A adicionar
                                        </span>
                                    </span>
                                    <div class="relative shrink-0">
                                        <button
                                            type="button"
                                            class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-md text-gray-400 transition hover:bg-red-50 hover:text-red-600"
                                            :aria-label="`Remover ${student.label}`"
                                            :disabled="
                                                loading || removingStudent
                                            "
                                            @click="
                                                requestRemoval(student.value)
                                            "
                                        >
                                            <X class="h-4 w-4" />
                                        </button>
                                        <div
                                            v-if="
                                                confirmRemoveId ===
                                                student.value
                                            "
                                            class="absolute top-9 right-0 z-50 w-64 rounded-lg border border-gray-200 bg-white p-3 shadow-lg"
                                        >
                                            <p
                                                class="text-xs leading-relaxed text-gray-700"
                                            >
                                                Isso removerá o aluno e
                                                cancelará todos os agendamentos
                                                dele neste horário.
                                            </p>
                                            <div
                                                class="mt-3 flex justify-end gap-2"
                                            >
                                                <button
                                                    type="button"
                                                    class="cursor-pointer text-xs font-medium text-gray-500 hover:text-gray-700"
                                                    @click="
                                                        confirmRemoveId = null
                                                    "
                                                >
                                                    Cancelar
                                                </button>
                                                <button
                                                    type="button"
                                                    class="cursor-pointer text-xs font-medium text-red-600 hover:text-red-700"
                                                    @click="
                                                        removeStudent(
                                                            student.value,
                                                        )
                                                    "
                                                >
                                                    Confirmar
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div
                                    v-if="loadingSlotStudents"
                                    class="flex h-40 items-center justify-center text-sm text-gray-500"
                                >
                                    Carregando estudantes...
                                </div>
                                <div
                                    v-else-if="!displayedStudents.length"
                                    class="flex h-40 items-center justify-center text-sm text-gray-500"
                                >
                                    Nenhum estudante inscrito.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <FormFooter
                :loading="loading"
                :save-disabled="saveDisabled"
                action="save"
                action-label="Adicionar estudantes"
                @cancel="close"
                @save="submit"
            />
        </div>
    </div>
</template>
