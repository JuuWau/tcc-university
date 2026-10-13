<?php

namespace App\Services;

use App\Constants\ActivityModules;
use App\Data\Dashboards\Receptionist\ReceptionistDashboardAppointmentsFiltersData;
use App\Data\Dashboards\Receptionist\ReceptionistDashboardStudentsFiltersData;
use App\Models\Appointment;
use App\Models\ScheduleEnrollment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class ReceptionistDashboardService
{
    public function receptionist(): array
    {
        $startDate = now()->startOfDay();
        $endDate = now()->endOfDay();

        $query = Appointment::query()
            ->whereBetween(
                'scheduled_start_at',
                [$startDate, $endDate]
            );

        return [
            'summary' => [
                'appointments' => (clone $query)->count(),

                'scheduled' => (clone $query)
                    ->where('status', Appointment::STATUS_SCHEDULED)
                    ->count(),

                'confirmed' => (clone $query)
                    ->where('status', Appointment::STATUS_CONFIRMED)
                    ->count(),

                'waiting' => (clone $query)
                    ->where('status', Appointment::STATUS_WAITING)
                    ->count(),

                'completed' => (clone $query)
                    ->where('status', Appointment::STATUS_COMPLETED)
                    ->count(),
            ],
        ];
    }

    public function paginateReceptionistAppointments(ReceptionistDashboardAppointmentsFiltersData $filters): LengthAwarePaginator
    {
        $query = Appointment::query()
            ->with([
                'patient:id,name',
                'student.person:id,name',
                'slot.clinic:id,name',
                'slot.period:id,academic_year,semester',
            ])
            ->when(
                $filters->universityId,
                fn ($query) => $query->whereHas(
                    'patient',
                    fn ($query) => $query->where(
                        'university_id',
                        $filters->universityId
                    )
                )
            )
            ->whereBetween(
                'scheduled_start_at',
                [
                    now()->startOfDay(),
                    now()->endOfDay(),
                ]
            )
            ->when(
                $filters->status,
                fn ($query) => $query->where(
                    'status',
                    $filters->status
                )
            )->when(
                $filters->clinicId,
                fn ($query) => $query->whereHas(
                    'slot.clinic',
                    fn ($query) => $query->where(
                        'clinics.id',
                        $filters->clinicId
                    )
                )
            )->when(
                $filters->periodId,
                fn ($query) => $query->whereHas(
                    'slot.period',
                    fn ($query) => $query->where(
                        'periods.id',
                        $filters->periodId
                    )
                )
            );

        $query->when($filters->search, function ($query) use ($filters) {
            $query->where(function ($q) use ($filters) {
                $q->whereHas(
                    'patient',
                    fn ($patient) => $patient->where(
                        'name',
                        'ilike',
                        "%{$filters->search}%"
                    )
                );

                $q->orWhereHas(
                    'student.person',
                    fn ($person) => $person->where(
                        'name',
                        'ilike',
                        "%{$filters->search}%"
                    )
                );

                $q->orWhereHas(
                    'slot.clinic',
                    fn ($clinic) => $clinic->where(
                        'name',
                        'ilike',
                        "%{$filters->search}%"
                    )
                );
            });
        });

        if ($filters->sortField === 'patient') {
            $query->join(
                'patients',
                'appointments.patient_id',
                '=',
                'patients.id'
            )
                ->join(
                    'people as patient_people',
                    'patients.person_id',
                    '=',
                    'patient_people.id'
                )
                ->orderBy(
                    'patient_people.name',
                    $filters->sortDir
                )
                ->select('appointments.*');
        } elseif ($filters->sortField === 'student') {
            $query->join(
                'students',
                'appointments.student_id',
                '=',
                'students.id'
            )
                ->join(
                    'people as student_people',
                    'students.person_id',
                    '=',
                    'student_people.id'
                )
                ->orderBy(
                    'student_people.name',
                    $filters->sortDir
                )
                ->select('appointments.*');
        } elseif ($filters->sortField === 'clinic') {
            $query->join(
                'schedule_enrollments',
                'appointments.schedule_enrollment_id',
                '=',
                'schedule_enrollments.id'
            )
                ->join(
                    'schedule_slots',
                    'schedule_enrollments.schedule_slot_id',
                    '=',
                    'schedule_slots.id'
                )
                ->join(
                    'clinics',
                    'schedule_slots.clinic_id',
                    '=',
                    'clinics.id'
                )
                ->orderBy(
                    'clinics.name',
                    $filters->sortDir
                )
                ->select('appointments.*');
        } elseif ($filters->sortField === 'status') {
            $query->orderBy(
                'appointments.status',
                $filters->sortDir
            );
        } else {
            $query->orderBy(
                'appointments.scheduled_start_at',
                $filters->sortDir
            )
                ->orderBy(
                    'appointments.id',
                    $filters->sortDir
                );
        }

        return $query->paginate(
            $filters->perPage,
            ['*'],
            'page',
            $filters->page
        );
    }

    public function updateAppointmentStatus(Appointment $appointment, string $status): Appointment
    {
        if (! in_array($status, Appointment::statuses(), true)) {
            throw ValidationException::withMessages(['status' => 'Esse status não é válido.']);
        }

        $appointment->loadMissing('patient');

        $appointment->fill(['status' => $status]);

        $changes = ActivityLogService::getChanges($appointment);

        $appointment->save();

        ActivityLogService::updated(
            ActivityModules::APPOINTMENTS,
            "Atualizou o status do agendamento do paciente '{$appointment->patient?->code} - {$appointment->patient?->name}'.",
            $appointment,
            $changes,
        );

        return $appointment->refresh();
    }

    public function paginateReceptionistStudents(ReceptionistDashboardStudentsFiltersData $filters): LengthAwarePaginator
    {
        return ScheduleEnrollment::query()
            ->with([
                'student.person:id,name',
                'slot.clinic:id,name',
                'slot.period:id,academic_year,semester',
            ])
            ->withCount('appointments')
            ->whereHas('slot', function (Builder $query) use ($filters) {
                $query
                    ->where('university_id', $filters->universityId)
                    ->whereDate('date', today());

                if ($filters->clinicId) {
                    $query->where('clinic_id', $filters->clinicId);
                }

                if ($filters->periodId) {
                    $query->where('period_id', $filters->periodId);
                }
            })
            ->when($filters->status, function (Builder $query) use ($filters) {
                $query->where('status', $filters->status);
            })
            ->when($filters->search, function (Builder $query) use ($filters) {
                $query->whereHas('student.person', function (Builder $query) use ($filters) {
                    $query->where('name', 'ilike', "%{$filters->search}%");
                });
            })
            ->orderBy('schedule_slot_id')
            ->orderBy('student_id')
            ->paginate(
                $filters->perPage,
                ['*'],
                'page',
                $filters->page,
            );
    }
}
