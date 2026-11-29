import type { ComputedRef, Ref } from 'vue';

export interface AppointmentConfirmation {
    id: number;
    scheduled_start_at: string;
    scheduled_end_at: string;
    student: {
        id: number;
        name: string;
    };
    clinic: {
        id: number;
        name: string;
    };
    status: AppointmentConfirmationStatus;
}

export interface AppointmentsConfirmationContext {
    appointments: ComputedRef<AppointmentConfirmation[]>;
    clinics: ComputedRef<ClinicOption[]>;
    periods: ComputedRef<PeriodOption[]>;
    filters: Ref<AppointmentsConfirmationFilters>;
    loading: Ref<boolean>;
    page: Ref<number>;
    perPage: Ref<number>;
    total: Ref<number>;
    totalPages: Ref<number>;
    fromTo: ComputedRef<string>;
    searchAppointments(page?: number): Promise<void>;
    clearFilters(): void;
    updateAppointmentStatus(id: number, status: AppointmentConfirmationStatusUpdate): Promise<boolean>;
}

export type AppointmentConfirmationStatus =
    | 'scheduled'
    | 'confirmed';

export type AppointmentConfirmationStatusUpdate =
    | AppointmentConfirmationStatus
    | 'canceled';

export interface AppointmentConfirmationPaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

export interface AppointmentConfirmationPaginatedResponse {
    data: AppointmentConfirmation[];
    meta: AppointmentConfirmationPaginationMeta;
}

export interface AppointmentsConfirmationFilters {
    date: string | null;
    clinic_id: number | null;
    period_id: string | null;
    status: AppointmentConfirmationStatus | null;
}

export interface ClinicOption {
    id: number;
    label: string;
}

export interface PeriodOption {
    id: string;
    label: string;
}
