<?php

namespace App\Services;

use App\Data\Dashboards\Admin\DashboardAppointmentsTableFiltersData;
use App\Data\Dashboards\Admin\DashboardFiltersData;
use App\Data\Dashboards\Admin\DashboardPatientsTableFiltersData;
use App\Data\Dashboards\Admin\DashboardStudentsTableFiltersData;
use App\Data\Dashboards\Receptionist\ReceptionistDashboardAppointmentsFiltersData;
use App\Data\Dashboards\Receptionist\ReceptionistDashboardStudentsFiltersData;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\ScheduleEnrollment;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class DashboardService
{
        public function admin(DashboardFiltersData $filters): array
        {
                [$startDate, $endDate] = $this->resolvePeriod(
                        $filters->period,
                        $filters->startDate,
                        $filters->endDate,
                );

                [$comparisonStartDate, $comparisonEndDate] = $this->resolveComparisonPeriod(
                        $startDate,
                        $endDate,
                );

                return [
                        'summary' => [
                                'new_students' => $this->countStudents(
                                        $filters->universityId,
                                        $startDate,
                                        $endDate,
                                ),
                                'new_patients' => $this->countPatients(
                                        $filters->universityId,
                                        $startDate,
                                        $endDate,
                                ),
                                'appointments' => $this->countAppointments(
                                        $filters->universityId,
                                        $startDate,
                                        $endDate,
                                ),
                                'employees' => $this->countEmployees(
                                        $filters->universityId,
                                        $startDate,
                                        $endDate,
                                ),
                        ],

                        'comparison' => [
                                'new_students' => $this->countStudents(
                                        $filters->universityId,
                                        $comparisonStartDate,
                                        $comparisonEndDate,
                                ),
                                'new_patients' => $this->countPatients(
                                        $filters->universityId,
                                        $comparisonStartDate,
                                        $comparisonEndDate,
                                ),
                                'appointments' => $this->countAppointments(
                                        $filters->universityId,
                                        $comparisonStartDate,
                                        $comparisonEndDate,
                                ),
                                'employees' => $this->countEmployees(
                                        $filters->universityId,
                                        $comparisonStartDate,
                                        $comparisonEndDate,
                                ),
                        ],

                        'appointments_evolution' => $this->appointmentsEvolution(
                                $filters,
                                $startDate,
                                $endDate,
                        ),

                        'new_students_evolution' => $this->studentsEvolution(
                                $filters,
                                $startDate,
                                $endDate,
                        ),

                        'new_patients_evolution' => $this->patientsEvolution(
                                $filters,
                                $startDate,
                                $endDate,
                        ),

                        'appointments_by_status' => $this->appointmentsByStatus(
                                $filters->universityId,
                                $startDate,
                                $endDate,
                        ),

                        'appointments_by_clinic' => $this->appointmentsByClinic(
                                $filters->universityId,
                                $startDate,
                                $endDate,
                        ),
                ];
        }

        public function paginateAppointments(DashboardAppointmentsTableFiltersData $filters): LengthAwarePaginator
        {
                [$startDate, $endDate] = $this->resolvePeriod(
                        $filters->period,
                        $filters->startDate,
                        $filters->endDate,
                );

                $query = Appointment::query()
                        ->with([
                                'patient',
                                'student.person:id,name',
                                'slot.clinic:id,name',
                        ])
                        ->when(
                                $filters->universityId,
                                fn($query) => $query->whereHas(
                                        'patient',
                                        fn($query) => $query->where(
                                                'university_id',
                                                $filters->universityId
                                        )
                                )
                        )
                        ->whereBetween(
                                'scheduled_start_at',
                                [$startDate, $endDate],
                        );

                $query->when($filters->search, function ($query) use ($filters) {
                        $query->where(function ($q) use ($filters) {
                                $q->whereHas('patient.person', function ($person) use ($filters) {
                                        $person->where(
                                                'name',
                                                'ilike',
                                                "%{$filters->search}%"
                                        );
                                });

                                $q->orWhereHas('student.person', function ($person) use ($filters) {
                                        $person->where(
                                                'name',
                                                'ilike',
                                                "%{$filters->search}%"
                                        );
                                });

                                $q->orWhereHas('slot.clinic', function ($clinic) use ($filters) {
                                        $clinic->where(
                                                'name',
                                                'ilike',
                                                "%{$filters->search}%"
                                        );
                                });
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

        public function paginateStudents(DashboardStudentsTableFiltersData $filters): LengthAwarePaginator
        {
                [$startDate, $endDate] = $this->resolvePeriod(
                        $filters->period,
                        $filters->startDate,
                        $filters->endDate,
                );

                $query = Student::query()
                        ->with([
                                'person:id,name',
                        ])
                        ->when(
                                $filters->universityId,
                                fn($query) => $query->where(
                                        'university_id',
                                        $filters->universityId
                                )
                        )
                        ->whereBetween(
                                'students.created_at',
                                [$startDate, $endDate],
                        );

                if ($filters->sortField === 'name') {
                        $query->join(
                                'people',
                                'students.person_id',
                                '=',
                                'people.id'
                        )
                                ->orderBy(
                                        'people.name',
                                        $filters->sortDir
                                )
                                ->select('students.*');
                } elseif ($filters->sortField === 'registration') {
                        $query->orderBy(
                                'students.registration',
                                $filters->sortDir
                        );
                } else {
                        $query->orderBy(
                                'students.created_at',
                                $filters->sortDir
                        )
                                ->orderBy(
                                        'students.id',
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

        public function paginatePatients(DashboardPatientsTableFiltersData $filters): LengthAwarePaginator
        {
                [$startDate, $endDate] = $this->resolvePeriod(
                        $filters->period,
                        $filters->startDate,
                        $filters->endDate,
                );

                $query = Patient::query()
                        ->when(
                                $filters->universityId,
                                fn($query) => $query->where(
                                        'university_id',
                                        $filters->universityId
                                )
                        )
                        ->whereBetween(
                                'patients.created_at',
                                [$startDate, $endDate],
                        );

                if ($filters->sortField === 'name') {
                        $query->join(
                                'people',
                                'patients.person_id',
                                '=',
                                'people.id'
                        )
                                ->orderBy(
                                        'people.name',
                                        $filters->sortDir
                                )
                                ->select('patients.*');
                } elseif ($filters->sortField === 'patient_type') {
                        $query->orderBy(
                                'patients.patient_type',
                                $filters->sortDir
                        );
                } else {
                        $query->orderBy(
                                'patients.created_at',
                                $filters->sortDir
                        )
                                ->orderBy(
                                        'patients.id',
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
                                fn($query) => $query->whereHas(
                                        'patient',
                                        fn($query) => $query->where(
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
                                fn($query) => $query->where(
                                        'status',
                                        $filters->status
                                )
                        )->when(
                                $filters->clinicId,
                                fn($query) => $query->whereHas(
                                        'slot.clinic',
                                        fn($query) => $query->where(
                                                'clinics.id',
                                                $filters->clinicId
                                        )
                                )
                        )->when(
                                $filters->periodId,
                                fn($query) => $query->whereHas(
                                        'slot.period',
                                        fn($query) => $query->where(
                                                'periods.id',
                                                $filters->periodId
                                        )
                                )
                        );

                $query->when($filters->search, function ($query) use ($filters) {
                        $query->where(function ($q) use ($filters) {
                                $q->whereHas(
                                        'patient',
                                        fn($patient) => $patient->where(
                                                'name',
                                                'ilike',
                                                "%{$filters->search}%"
                                        )
                                );

                                $q->orWhereHas(
                                        'student.person',
                                        fn($person) => $person->where(
                                                'name',
                                                'ilike',
                                                "%{$filters->search}%"
                                        )
                                );

                                $q->orWhereHas(
                                        'slot.clinic',
                                        fn($clinic) => $clinic->where(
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
                if (!in_array($status, Appointment::statuses(), true)) {
                        throw ValidationException::withMessages(['status' => 'Esse status não é válido.',]);
                }

                $appointment->update(['status' => $status,]);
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

        private function resolvePeriod(string $period, ?string $startDate = null, ?string $endDate = null): array
        {
                if ($period === 'custom') {
                        return [
                                Carbon::parse($startDate)->startOfDay(),
                                Carbon::parse($endDate)->endOfDay(),
                        ];
                }

                $date = now();

                return match ($period) {
                        'day' => [
                                $date->copy()->startOfDay(),
                                $date->copy()->endOfDay(),
                        ],

                        'week' => [
                                $date->copy()->startOfWeek(),
                                $date->copy()->endOfWeek(),
                        ],

                        'year' => [
                                $date->copy()->startOfYear(),
                                $date->copy()->endOfYear(),
                        ],

                        default => [
                                $date->copy()->startOfMonth(),
                                $date->copy()->endOfMonth(),
                        ],
                };
        }

        private function resolveComparisonPeriod(
                Carbon $startDate,
                Carbon $endDate,
        ): array {
                return [
                        $startDate->copy()->subYear(),
                        $endDate->copy()->subYear(),
                ];
        }

        private function countStudents(
                ?int $universityId,
                Carbon $startDate,
                Carbon $endDate,
        ): int {
                return Student::query()
                        ->where('university_id', $universityId)
                        ->whereBetween('created_at', [$startDate, $endDate])
                        ->count();
        }

        private function countPatients(?int $universityId, Carbon $startDate, Carbon $endDate,): int
        {
                return Patient::query()
                        ->where('university_id', $universityId)
                        ->whereBetween('created_at', [$startDate, $endDate])
                        ->count();
        }

        private function countAppointments(?int $universityId, Carbon $startDate, Carbon $endDate): int
        {
                return Appointment::query()
                        ->whereHas('patient', function ($query) use ($universityId) {
                                $query->where('university_id', $universityId);
                        })
                        ->whereBetween(
                                'scheduled_start_at',
                                [$startDate, $endDate],
                        )
                        ->count();
        }

        private function countEmployees(?int $universityId, Carbon $startDate, Carbon $endDate): int
        {
                return User::query()
                        ->where('university_id', $universityId)
                        ->whereBetween('created_at', [$startDate, $endDate])
                        ->whereDoesntHave('student')
                        ->count();
        }

        private function appointmentsByStatus(?int $universityId, Carbon $startDate, Carbon $endDate,): array
        {
                $totals = Appointment::query()
                        ->whereHas('patient', function ($query) use ($universityId) {
                                $query->where('university_id', $universityId);
                        })
                        ->whereBetween(
                                'scheduled_start_at',
                                [$startDate, $endDate],
                        )
                        ->selectRaw('status, COUNT(*) as total')
                        ->groupBy('status')
                        ->pluck('total', 'status');

                return collect(Appointment::statuses())
                        ->map(fn($status) => [
                                'status' => $status,
                                'total' => (int) ($totals[$status] ?? 0),
                        ])
                        ->all();
        }

        private function appointmentsByClinic(?int $universityId, Carbon $startDate, Carbon $endDate,): array
        {
                return Appointment::query()
                        ->join(
                                'schedule_enrollments',
                                'schedule_enrollments.id',
                                '=',
                                'appointments.schedule_enrollment_id',
                        )
                        ->join(
                                'schedule_slots',
                                'schedule_slots.id',
                                '=',
                                'schedule_enrollments.schedule_slot_id',
                        )
                        ->join(
                                'clinics',
                                'clinics.id',
                                '=',
                                'schedule_slots.clinic_id',
                        )
                        ->where('schedule_slots.university_id', $universityId)
                        ->whereBetween(
                                'appointments.scheduled_start_at',
                                [$startDate, $endDate],
                        )
                        ->selectRaw('
                                clinics.id,
                                clinics.name as clinic,
                                COUNT(appointments.id) as total
                        ')
                        ->groupBy('clinics.id', 'clinics.name')
                        ->orderByDesc('total')
                        ->get()
                        ->map(fn($clinic) => [
                                'clinic' => $clinic->clinic,
                                'total' => (int) $clinic->total,
                        ])
                        ->values()
                        ->all();
        }

        private function appointmentsEvolution(DashboardFiltersData $filters, Carbon $startDate, Carbon $endDate,): array
        {
                return $this->evolution(
                        $filters,
                        $startDate,
                        $endDate,
                        fn($periodStart, $periodEnd) => $this->countAppointments(
                                $filters->universityId,
                                $periodStart,
                                $periodEnd,
                        ),
                );
        }

        private function studentsEvolution(DashboardFiltersData $filters, Carbon $startDate, Carbon $endDate,): array
        {
                return $this->evolution(
                        $filters,
                        $startDate,
                        $endDate,
                        fn($periodStart, $periodEnd) => $this->countStudents(
                                $filters->universityId,
                                $periodStart,
                                $periodEnd,
                        ),
                );
        }

        private function patientsEvolution(DashboardFiltersData $filters, Carbon $startDate, Carbon $endDate,): array
        {
                return $this->evolution(
                        $filters,
                        $startDate,
                        $endDate,
                        fn($periodStart, $periodEnd) => $this->countPatients(
                                $filters->universityId,
                                $periodStart,
                                $periodEnd,
                        ),
                );
        }

        private function evolution(DashboardFiltersData $filters, Carbon $startDate, Carbon $endDate, callable $callback,): array
        {
                $periods = $this->splitPeriod(
                        $filters->period,
                        $startDate,
                        $endDate,
                );

                return collect($periods)
                        ->map(function (array $period) use ($callback) {
                                return [
                                        'label' => $period['label'],
                                        'total' => $callback(
                                                $period['start'],
                                                $period['end'],
                                        ),
                                ];
                        })
                        ->values()
                        ->all();
        }

        private function splitPeriod(string $period, Carbon $startDate, Carbon $endDate,): array
        {
                if ($period === 'day') {
                        return [[
                                'label' => $startDate->format('d/m'),
                                'start' => $startDate,
                                'end' => $endDate,
                        ]];
                }

                if ($period === 'week') {
                        return collect(CarbonPeriod::create(
                                $startDate->copy()->startOfDay(),
                                $endDate->copy()->startOfDay(),
                        ))
                                ->map(fn(Carbon $date) => [
                                        'label' => $date->format('D'),
                                        'start' => $date->copy()->startOfDay(),
                                        'end' => $date->copy()->endOfDay(),
                                ])
                                ->all();
                }

                if ($period === 'year') {
                        return collect(CarbonPeriod::create(
                                $startDate->copy()->startOfMonth(),
                                '1 month',
                                $endDate->copy()->startOfMonth(),
                        ))
                                ->map(fn(Carbon $date) => [
                                        'label' => $date->format('M'),
                                        'start' => $date->copy()->startOfMonth(),
                                        'end' => $date->copy()->endOfMonth(),
                                ])
                                ->all();
                }

                return collect(CarbonPeriod::create(
                        $startDate->copy()->startOfDay(),
                        $endDate->copy()->startOfDay(),
                ))
                        ->map(fn(Carbon $date) => [
                                'label' => $date->format('d/m'),
                                'start' => $date->copy()->startOfDay(),
                                'end' => $date->copy()->endOfDay(),
                        ])
                        ->all();
        }
}
