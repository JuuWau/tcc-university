<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AppointmentConfirmationService
{
        public function __construct(private AppointmentService $appointmentService) {}

        public function list(
                User $user,
                array $filters = [],
                int $perPage = 10,
                int $page = 1,
        ): LengthAwarePaginator
        {
                $query = $this->getAppointmentsQuery($user)
                        ->with([
                                'patient',
                                'student',
                                'slot.clinic',
                                'slot.period',
                        ]);

                if (!empty($filters['clinic_id'])) {
                        $query->whereHas(
                                'slot',
                                function (Builder $query) use ($filters) {
                                        $query->where(
                                                'clinic_id',
                                                $filters['clinic_id']
                                        );
                                }
                        );
                }

                if (!empty($filters['period_id'])) {
                        $query->whereHas(
                                'slot',
                                function (Builder $query) use ($filters) {
                                        $query->where(
                                                'period_id',
                                                $filters['period_id']
                                        );
                                }
                        );
                }

                if (!empty($filters['date'])) {
                        $query->whereDate(
                                'scheduled_start_at',
                                $filters['date']
                        );
                }

                if (!empty($filters['status'])) {
                        $query->where(
                                'status',
                                $filters['status']
                        );
                }

                return $query
                        ->orderBy('scheduled_start_at')
                        ->orderBy('id')
                        ->paginate($perPage, ['*'], 'page', $page);
        }

        public function updateStatus(Appointment $appointment, string $status): Appointment
        {
                return $this->appointmentService->updateStatus($appointment, $status);
        }

        public function getAvailableClinics(User $user, ?int $universityId)
        {
                return $this->getAppointmentsQuery($user)
                        ->with('slot.clinic')
                        ->get()
                        ->pluck('slot.clinic')
                        ->filter()
                        ->filter(function ($clinic) use ($universityId) {
                                return $clinic->active
                                        && (
                                                !$universityId
                                                || $clinic->university_id === $universityId
                                        );
                        })
                        ->unique('id')
                        ->sortBy('name')
                        ->values()
                        ->map(fn($clinic) => [
                                'id' => $clinic->id,
                                'label' => $clinic->name,
                        ]);
        }

        public function getAvailablePeriods(User $user, ?int $universityId)
        {
                if ($user->hasRole(Role::STUDENT)) {
                        return $user->student
                                ?->periods()
                                ->when(
                                        $universityId,
                                        fn(Builder $query) => $query->where(
                                                'university_id',
                                                $universityId
                                        )
                                )
                                ->orderByDesc('calendar_year')
                                ->orderByDesc('semester')
                                ->get()
                                ->map(fn($period) => [
                                        'id' => $period->id,
                                        'label' => $period->label,
                                ])
                                ?? collect();
                }

                return $this->getAppointmentsQuery($user)
                        ->with('slot.period')
                        ->get()
                        ->pluck('slot.period')
                        ->filter()
                        ->filter(function ($period) use ($universityId) {
                                return !$universityId
                                        || $period->university_id === $universityId;
                        })
                        ->unique('id')
                        ->sortByDesc('calendar_year')
                        ->sortByDesc('semester')
                        ->values()
                        ->map(fn($period) => [
                                'id' => $period->id,
                                'label' => $period->label,
                        ]);
        }

        private function getAppointmentsQuery(User $user): Builder
        {
                $query = Appointment::query()
                        ->whereIn('status', [
                                Appointment::STATUS_SCHEDULED,
                                Appointment::STATUS_CONFIRMED,
                        ]);

                if ($user->hasRole(Role::STUDENT)) {
                        $query->whereHas(
                                'student',
                                fn(Builder $query) => $query->where(
                                        'user_id',
                                        $user->id
                                )
                        );
                }

                return $query;
        }
}
