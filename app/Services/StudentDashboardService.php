<?php

namespace App\Services;

use App\Data\Dashboards\Student\StudentDashboardAppointmentsFiltersData;
use App\Data\Dashboards\Student\StudentDashboardPatientsFiltersData;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class StudentDashboardService
{
    public function dashboard(User $user): array
    {
        $student = $this->resolveStudent($user);
        [$start, $end] = $this->upcomingWindow();

        $upcomingAppointments = $this->upcomingAppointmentsQuery($student, $start, $end)
            ->with([
                'patient:id,name',
                'slot.clinic.specialties:id,name',
            ])
            ->orderBy('scheduled_start_at')
            ->orderBy('id')
            ->get();

        $scheduleAppointments = $this->upcomingAppointmentsQuery(
            $student,
            today()->startOfDay(),
            $end,
        )
            ->with([
                'patient:id,name',
                'slot.clinic.specialties:id,name',
            ])
            ->orderBy('scheduled_start_at')
            ->orderBy('id')
            ->get();

        $linkedPatientIds = $student->patients()->pluck('patients.id');
        $canViewPatients = $user->can('patients.personal-page.view');

        return [
            'summary' => [
                'upcoming_clinic_days' => $upcomingAppointments
                    ->map(fn (Appointment $appointment) => $this->appointmentDate($appointment))
                    ->unique()
                    ->count(),
                'upcoming_appointments' => $upcomingAppointments->count(),
                'patients' => $linkedPatientIds->count(),
                'completed_appointments' => Appointment::query()
                    ->where('student_id', $student->id)
                    ->where('status', Appointment::STATUS_COMPLETED)
                    ->count(),
            ],
            'can_view_patients' => $canViewPatients,
            'schedule' => $this->groupSchedule(
                $scheduleAppointments,
                $canViewPatients,
                $linkedPatientIds,
            ),
        ];
    }

    public function paginateAppointments(User $user, StudentDashboardAppointmentsFiltersData $filters): LengthAwarePaginator 
    {
        $student = $this->resolveStudent($user);
        [$start, $end] = $this->upcomingWindow();

        $query = $this->upcomingAppointmentsQuery($student, $start, $end)
            ->with([
                'patient:id,name',
                'slot.clinic.specialties:id,name',
            ]);

        $this->sortAppointments($query, $filters);

        $appointments = $query->paginate(
            $filters->perPage,
            ['*'],
            'page',
            $filters->page,
        );

        $this->attachPatientViewFlags(
            $appointments->getCollection(),
            $user,
            $student,
        );

        return $appointments;
    }

    public function paginatePatients(User $user, StudentDashboardPatientsFiltersData $filters): LengthAwarePaginator 
    {
        $student = $this->resolveStudent($user);

        $appointmentsCountSub = Appointment::query()
            ->selectRaw('count(*)')
            ->whereColumn('appointments.patient_id', 'patients.id')
            ->where('appointments.student_id', $student->id)
            ->whereNull('appointments.deleted_at')
            ->where('appointments.status', Appointment::STATUS_COMPLETED);

        $lastAppointmentSub = Appointment::query()
            ->selectRaw('MAX(appointments.finished_at)')
            ->whereColumn('appointments.patient_id', 'patients.id')
            ->where('appointments.student_id', $student->id)
            ->where('appointments.status', Appointment::STATUS_COMPLETED)
            ->whereNotNull('appointments.finished_at')
            ->whereNull('appointments.deleted_at');

        $nextAppointmentSub = Appointment::query()
            ->selectRaw('min(scheduled_start_at)')
            ->whereColumn('appointments.patient_id', 'patients.id')
            ->where('appointments.student_id', $student->id)
            ->where('appointments.scheduled_start_at', '>=', now())
            ->whereIn('appointments.status', $this->upcomingStatuses())
            ->whereNull('appointments.deleted_at')
            ->where("status", [
                Appointment::STATUS_SCHEDULED,
                Appointment::STATUS_CONFIRMED,
                Appointment::STATUS_WAITING,
            ]);

        $query = Patient::query()
            ->select('patients.*')
            ->selectSub($appointmentsCountSub, 'appointments_count')
            ->selectSub($lastAppointmentSub, 'last_appointment_at')
            ->selectSub($nextAppointmentSub, 'next_appointment_at')
            ->whereHas(
                'students',
                fn (Builder $query) => $query->where('students.id', $student->id),
            );

        if ($filters->sortField === 'appointments_count') {
            $query->orderBy('appointments_count', $filters->sortDir)
                ->orderBy('patients.name', 'asc');
        } else {
            $query->orderBy('patients.name', $filters->sortDir)
                ->orderBy('patients.id', $filters->sortDir);
        }

        $patients = $query->paginate(
            $filters->perPage,
            ['*'],
            'page',
            $filters->page,
        );

        $this->attachPatientClinics($patients->getCollection(), $student);
        $this->attachPatientViewFlags(
            $patients->getCollection(),
            $user,
            $student,
            true,
        );

        return $patients;
    }

    /**
     * @return list<string>
     */
    private function upcomingStatuses(): array
    {
        return [
            Appointment::STATUS_SCHEDULED,
            Appointment::STATUS_CONFIRMED,
            Appointment::STATUS_WAITING,
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function upcomingWindow(): array
    {
        return [
            now(),
            now()->addDays(30)->endOfDay(),
        ];
    }

    private function upcomingAppointmentsQuery(Student $student, Carbon $start, Carbon $end,): Builder
    {
        return Appointment::query()
            ->where('student_id', $student->id)
            ->whereBetween('scheduled_start_at', [$start, $end])
            ->whereIn('status', $this->upcomingStatuses());
    }

    private function sortAppointments(Builder $query, StudentDashboardAppointmentsFiltersData $filters): void 
    {
        if ($filters->sortField === 'patient') {
            $query->join('patients', 'appointments.patient_id', '=', 'patients.id')
                ->orderBy('patients.name', $filters->sortDir)
                ->select('appointments.*');

            return;
        }

        if ($filters->sortField === 'clinic') {
            $query->join(
                'schedule_enrollments',
                'appointments.schedule_enrollment_id',
                '=',
                'schedule_enrollments.id',
            )
                ->join(
                    'schedule_slots',
                    'schedule_enrollments.schedule_slot_id',
                    '=',
                    'schedule_slots.id',
                )
                ->join(
                    'clinics',
                    'schedule_slots.clinic_id',
                    '=',
                    'clinics.id',
                )
                ->orderBy('clinics.name', $filters->sortDir)
                ->select('appointments.*');

            return;
        }

        if ($filters->sortField === 'status') {
            $query->orderBy('appointments.status', $filters->sortDir);

            return;
        }

        $query->orderBy('appointments.scheduled_start_at', $filters->sortDir)
            ->orderBy('appointments.id', $filters->sortDir);
    }

    /**
     * @param  Collection<int, Appointment>  $appointments
     * @param  Collection<int, int|string>  $linkedPatientIds
     * @return list<array<string, mixed>>
     */
    private function groupSchedule(Collection $appointments, bool $canViewPatients, Collection $linkedPatientIds): array 
    {
        return $appointments
            ->groupBy(fn (Appointment $appointment) => $this->appointmentDate($appointment))
            ->sortKeys()
            ->map(function (Collection $dayAppointments, string $date) use ($canViewPatients, $linkedPatientIds) {
                $clinics = $dayAppointments
                    ->groupBy(fn (Appointment $appointment) => $appointment->slot?->clinic?->id ?? 0)
                    ->map(function (Collection $clinicAppointments) {
                        $clinic = $clinicAppointments->first()?->slot?->clinic;

                        return [
                            'name' => $clinic?->name,
                            'specialties' => $clinic?->specialties
                                ?->pluck('name')
                                ->filter()
                                ->unique()
                                ->values()
                                ->all() ?? [],
                            'times' => $clinicAppointments
                                ->map(fn (Appointment $appointment) => $this->appointmentTime($appointment))
                                ->unique()
                                ->values()
                                ->all(),
                        ];
                    })
                    ->values()
                    ->all();

                return [
                    'date' => $date,
                    'appointments_count' => $dayAppointments->count(),
                    'clinics' => $clinics,
                    'appointments' => $dayAppointments
                        ->where("status", Appointment::STATUS_COMPLETED)
                        ->map(fn (Appointment $appointment) => [
                            'id' => $appointment->id,
                            'patient' => $appointment->patient?->name,
                            'patient_id' => $appointment->patient_id,
                            'clinic' => $appointment->slot?->clinic?->name,
                            'specialty' => $this->specialtyLabel($appointment),
                            'scheduled_start_at' => $appointment->scheduled_start_at?->toIso8601String(),
                            'status' => $appointment->status,
                            'can_view_patient' => $canViewPatients
                                && $linkedPatientIds->contains($appointment->patient_id),
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Patient>  $patients
     */
    private function attachPatientClinics(Collection $patients, Student $student): void
    {
        if ($patients->isEmpty()) {
            return;
        }

        $labels = Appointment::query()
            ->with(['slot.clinic.specialties:id,name'])
            ->where('student_id', $student->id)
            ->whereIn('patient_id', $patients->pluck('id'))
            ->get()
            ->groupBy('patient_id')
            ->map(function (Collection $appointments) {
                $clinics = $appointments
                    ->map(fn (Appointment $appointment) => $appointment->slot?->clinic)
                    ->filter()
                    ->unique('id')
                    ->values();

                return [
                    'clinic' => $clinics->pluck('name')->filter()->unique()->values()->implode(', ') ?: null,
                    'specialty' => $clinics
                        ->flatMap(fn ($clinic) => $clinic->specialties->pluck('name'))
                        ->filter()
                        ->unique()
                        ->values()
                        ->implode(', ') ?: null,
                ];
            });

        $patients->each(function (Patient $patient) use ($labels) {
            $row = $labels->get($patient->id, [
                'clinic' => null,
                'specialty' => null,
            ]);

            $patient->setAttribute('clinic', $row['clinic']);
            $patient->setAttribute('specialty', $row['specialty']);
        });
    }

    /**
     * @param  Collection<int, Appointment|Patient>  $records
     */
    private function attachPatientViewFlags(Collection $records, User $user, Student $student, bool $allLinked = false): void 
    {
        $canView = $user->can('patients.personal-page.view');

        if ($allLinked) {
            $records->each(fn ($record) => $record->setAttribute('can_view_patient', $canView));

            return;
        }

        $linkedPatientIds = $student->patients()->pluck('patients.id');

        $records->each(function ($record) use ($canView, $linkedPatientIds) {
            $record->setAttribute(
                'can_view_patient',
                $canView && $linkedPatientIds->contains($record->patient_id),
            );
        });
    }

    private function appointmentDate(Appointment $appointment): string
    {
        return $appointment->scheduled_start_at
            ->timezone((string) config('app.timezone'))
            ->toDateString();
    }

    private function appointmentTime(Appointment $appointment): string
    {
        return $appointment->scheduled_start_at
            ->timezone((string) config('app.timezone'))
            ->format('H:i');
    }

    private function specialtyLabel(Appointment $appointment): ?string
    {
        $names = $appointment->slot?->clinic?->specialties
            ?->pluck('name')
            ->filter()
            ->unique()
            ->values();

        return $names?->isNotEmpty() ? $names->implode(', ') : null;
    }

    private function resolveStudent(User $user): Student
    {
        $student = $user->student;

        if (! $student) {
            abort(403);
        }

        return $student;
    }
}
