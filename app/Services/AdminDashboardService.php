<?php

namespace App\Services;

use App\Data\Dashboards\Admin\DashboardAppointmentsTableFiltersData;
use App\Data\Dashboards\Admin\DashboardFiltersData;
use App\Data\Dashboards\Admin\DashboardPatientsTableFiltersData;
use App\Data\Dashboards\Admin\DashboardStudentsTableFiltersData;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class AdminDashboardService
{
    public function admin(DashboardFiltersData $filters): array
    {
        [$startDate, $endDate] = $this->resolvePeriod(
            $filters->period,
            $filters->startDate,
            $filters->endDate,
        );

        $universityId = $filters->universityId;
        $students = Student::query()->where('university_id', $universityId);
        $patients = Patient::query()->where('university_id', $universityId);
        $appointments = Appointment::query()->whereHas(
            'patient',
            fn ($query) => $query->where('university_id', $universityId),
        );
        $completedAppointments = (clone $appointments)->where('status', Appointment::STATUS_COMPLETED);
        $employees = User::query()->where('university_id', $universityId)->whereDoesntHave('student');

        $comparison = null;
        if ($startDate !== null && $endDate !== null) {
            [$previousStart, $previousEnd] = $this->resolveComparisonPeriod($startDate, $endDate);

            $comparison = [
                'new_students' => $this->filterDates(clone $students, 'created_at', $previousStart, $previousEnd)->count(),
                'new_patients' => $this->filterDates(clone $patients, 'created_at', $previousStart, $previousEnd)->count(),
                'appointments' => $this->filterDates(clone $completedAppointments, 'scheduled_start_at', $previousStart, $previousEnd)->count(),
                'employees' => $this->filterDates(clone $employees, 'created_at', $previousStart, $previousEnd)->count(),
            ];
        }

        $this->filterDates($students, 'created_at', $startDate, $endDate);
        $this->filterDates($patients, 'created_at', $startDate, $endDate);
        $this->filterDates($appointments, 'scheduled_start_at', $startDate, $endDate);
        $this->filterDates($completedAppointments, 'scheduled_start_at', $startDate, $endDate);
        $this->filterDates($employees, 'created_at', $startDate, $endDate);

        $dateFormat = $this->evolutionDateFormat($filters->period, $startDate, $endDate);
        $appointmentsByDate = $this->totalsByDate($completedAppointments, 'scheduled_start_at', $dateFormat);
        $studentsByDate = $this->totalsByDate($students, 'created_at', $dateFormat);
        $patientsByDate = $this->totalsByDate($patients, 'created_at', $dateFormat);
        $labels = $this->evolutionLabels(
            $filters->period,
            $dateFormat,
            $startDate,
            $endDate,
            array_keys($appointmentsByDate + $studentsByDate + $patientsByDate),
        );

        return [
            'summary' => [
                'new_students' => array_sum($studentsByDate),
                'new_patients' => array_sum($patientsByDate),
                'appointments' => array_sum($appointmentsByDate),
                'employees' => $employees->count(),
            ],
            'comparison' => $comparison,
            'appointments_evolution' => $this->evolution($labels, $appointmentsByDate),
            'new_students_evolution' => $this->evolution($labels, $studentsByDate),
            'new_patients_evolution' => $this->evolution($labels, $patientsByDate),
            'appointments_by_status' => $this->appointmentsByStatus($appointments),
            'appointments_by_clinic' => $this->appointmentsByClinic($universityId, $startDate, $endDate),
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
            ->where('appointments.status', Appointment::STATUS_COMPLETED)
            ->with([
                'patient',
                'student.person:id,name',
                'slot.clinic:id,name',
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
            );
        $this->filterDates($query, 'appointments.scheduled_start_at', $startDate, $endDate);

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
                fn ($query) => $query->where(
                    'university_id',
                    $filters->universityId
                )
            );
        $this->filterDates($query, 'students.created_at', $startDate, $endDate);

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
                fn ($query) => $query->where(
                    'university_id',
                    $filters->universityId
                )
            );
        $this->filterDates($query, 'patients.created_at', $startDate, $endDate);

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

    private function resolvePeriod(string $period, ?string $startDate = null, ?string $endDate = null): array
    {
        if ($period === 'all') {
            return [null, null];
        }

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

    private function resolveComparisonPeriod(Carbon $startDate,  Carbon $endDate): array 
    {
        $previousEnd = $endDate->copy()->subYear();

        if ($previousEnd->greaterThanOrEqualTo($startDate)) {
            $days = (int) $startDate->diffInDays($endDate->copy()->startOfDay()) + 1;

            return [
                $startDate->copy()->subDays($days),
                $startDate->copy()->subDay()->endOfDay(),
            ];
        }

        return [
            $startDate->copy()->subYear(),
            $previousEnd,
        ];
    }

    private function filterDates(Builder $query, string $column, ?Carbon $startDate, ?Carbon $endDate): Builder
    {
        if ($startDate !== null && $endDate !== null) {
            $query->where($column, '>=', $startDate)
                ->where($column, '<', $endDate->copy()->addDay()->startOfDay());
        }

        return $query;
    }

    private function appointmentsByStatus(Builder $query): array
    {
        $totals = $query->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(Appointment::statuses())
            ->map(fn ($status) => [
                'status' => $status,
                'total' => (int) ($totals[$status] ?? 0),
            ])
            ->all();
    }

    private function appointmentsByClinic(?int $universityId, ?Carbon $startDate, ?Carbon $endDate): array
    {
        $query = Appointment::query()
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
            ->where('appointments.status', Appointment::STATUS_COMPLETED);

        return $this->filterDates($query, 'appointments.scheduled_start_at', $startDate, $endDate)
            ->selectRaw('
                                clinics.id,
                                clinics.name as clinic,
                                COUNT(appointments.id) as total
                        ')
            ->groupBy('clinics.id', 'clinics.name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($clinic) => [
                'clinic' => $clinic->clinic,
                'total' => (int) $clinic->total,
            ])
            ->values()
            ->all();
    }

    private function evolutionDateFormat(string $period, ?Carbon $startDate, ?Carbon $endDate): string
    {
        if ($period === 'custom' && $startDate !== null && $endDate !== null) {
            $days = $startDate->diffInDays($endDate);

            return match (true) {
                $days > 730 => 'Y',
                $days > 31 => 'Y-m',
                default => 'Y-m-d',
            };
        }

        return match ($period) {
            'all' => 'Y',
            'year' => 'Y-m',
            default => 'Y-m-d',
        };
    }

    private function totalsByDate(Builder $query, string $column, string $dateFormat): array
    {
        [$length, $postgresFormat] = match ($dateFormat) {
            'Y' => [4, 'YYYY'],
            'Y-m' => [7, 'YYYY-MM'],
            default => [10, 'YYYY-MM-DD'],
        };

        $bucket = $query->getConnection()->getDriverName() === 'pgsql'
            ? "TO_CHAR($column, '$postgresFormat')"
            : "SUBSTR($column, 1, $length)";

        return $query->selectRaw("$bucket AS bucket, COUNT(*) AS total")
            ->groupBy('bucket')
            ->toBase()
            ->pluck('total', 'bucket')
            ->all();
    }

    private function evolutionLabels(
        string $period,
        string $dateFormat,
        ?Carbon $startDate,
        ?Carbon $endDate,
        array $bucketKeys,
    ): array {
        if ($startDate === null || $endDate === null) {
            $years = array_diff($bucketKeys, ['']);

            if ($years === []) {
                return [];
            }

            $startDate = Carbon::create((int) min($years), 1, 1);
            $endDate = Carbon::create((int) max($years), 1, 1);
        }

        $unit = match ($dateFormat) {
            'Y' => 'year',
            'Y-m' => 'month',
            default => 'day',
        };

        $labelFormat = match ($period) {
            'week' => 'D',
            'year' => 'M',
            default => match ($dateFormat) {
                'Y' => 'Y',
                'Y-m' => 'm/Y',
                default => 'd/m',
            },
        };

        return collect(CarbonPeriod::create(
            $startDate->copy()->startOf($unit),
            "1 $unit",
            $endDate->copy()->startOf($unit),
        ))->mapWithKeys(fn (Carbon $date) => [
            $date->format($dateFormat) => $date->format($labelFormat),
        ])->all();
    }

    private function evolution(array $labels, array $totals): array
    {
        return collect($labels)
            ->map(fn (string $label, int|string $bucket) => [
                'label' => $label,
                'total' => (int) ($totals[$bucket] ?? 0),
            ])
            ->values()
            ->all();
    }
}
