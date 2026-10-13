export interface StudentAppointment {
    id: number;
    date: string;
    start_time: string;
    end_time: string;
    status: string;
    clinic: {
        id: number;
        name: string;
    } | null;
    period: {
        id: number;
        name: string;
    } | null;
    patient: {
        id: number;
        name: string;
    } | null;
    procedure: {
        id: number;
        name: string;
    } | null;
    responsibles: {
        id: number;
        name: string;
    }[];
}
