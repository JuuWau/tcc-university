import axios from 'axios';
import { shallowReactive } from 'vue';

type AppointmentSection = 'upcoming' | 'completed';

export interface AppointmentPagination {
    current_page: number;
    from: number | null;
    last_page: number;
    to: number | null;
    total: number;
}

interface AppointmentPage<Appointment> {
    appointments: Appointment[];
    pagination: AppointmentPagination;
    loading: boolean;
    error: boolean;
}

type AppointmentResponse<Appointment> = Partial<
    Record<AppointmentSection, Appointment[]>
> & {
    meta: Partial<Record<AppointmentSection, AppointmentPagination>>;
};

function emptyPage<Appointment>(): AppointmentPage<Appointment> {
    return {
        appointments: [],
        pagination: {
            current_page: 1,
            from: null,
            last_page: 1,
            to: null,
            total: 0,
        },
        loading: false,
        error: false,
    };
}

export function useAppointmentPages<Appointment>(url: string) {
    const pages = {
        upcoming: shallowReactive(emptyPage<Appointment>()),
        completed: shallowReactive(emptyPage<Appointment>()),
    };

    async function loadAppointments(section?: AppointmentSection, page = 1) {
        const sections = section
            ? [section]
            : (['upcoming', 'completed'] as const);

        if (sections.some((key) => pages[key].loading)) return;

        for (const key of sections) {
            pages[key].loading = true;
            pages[key].error = false;
        }

        try {
            const { data } = await axios.get<AppointmentResponse<Appointment>>(
                url,
                {
                    params: { section, page },
                },
            );

            for (const key of sections) {
                pages[key].appointments = data[key] ?? [];
                pages[key].pagination =
                    data.meta[key] ?? emptyPage().pagination;
            }
        } catch {
            for (const key of sections) pages[key].error = true;
        } finally {
            for (const key of sections) pages[key].loading = false;
        }
    }

    return { pages, loadAppointments };
}
