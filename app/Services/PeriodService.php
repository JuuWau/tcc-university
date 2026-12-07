<?php

namespace App\Services;

use App\Constants\ActivityModules;
use App\Data\Periods\PeriodTableFiltersData;
use App\Models\Clinic;
use App\Models\Period;
use App\Models\Role;
use App\Models\StudentPeriod;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\JsonResponse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PeriodService
{
        public function paginate(PeriodTableFiltersData $filters): LengthAwarePaginator
        {
                $search = Str::of($filters->search ?? '')
                        ->replace(['º', 'ª', '°'], ' ')
                        ->squish()
                        ->lower()
                        ->toString();

                $query = Period::query()
                        ->when(
                                $filters->universityId,
                                fn ($q) => $q->where('university_id', $filters->universityId)
                        )
                        ->when($search !== '', fn ($query) => $query->whereRaw(
                                "(CAST(academic_year AS TEXT) || ' ano ' || CAST(semester AS TEXT)
                                        || ' semestre de ' || CAST(calendar_year AS TEXT)) LIKE ?",
                                ["%{$search}%"],
                        ));

                $query->orderBy($filters->sortField, $filters->sortDir)
                        ->orderBy('id', $filters->sortDir);

                return $query->paginate(
                        $filters->perPage,
                        ['*'],
                        'page',
                        $filters->page
                );
        }

        /**
         * Return all periods from a university
         */
        public function all(int $universityId, ?int $calendarYear = null)
        {
                return Period::orderBy('calendar_year')
                        ->where('university_id', $universityId)
                        ->when($calendarYear !== null, fn ($query) => $query
                                ->where('calendar_year', $calendarYear)
                                ->orderByDesc('semester')
                                ->orderByDesc('academic_year'))
                        ->get();
        }

        public function calendarYears(?int $universityId): array
        {
                return Period::query()
                        ->where('university_id', $universityId)
                        ->distinct()
                        ->orderByDesc('calendar_year')
                        ->pluck('calendar_year')
                        ->map(fn ($year) => (int) $year)
                        ->all();
        }

        public function update(Period $period, array $data): Period
        {
                return DB::transaction(function () use ($period, $data) {
                        $period->fill([
                                'academic_year' => $data['academic_year'],
                                'semester' => $data['semester'],
                                'calendar_year' => $data['calendar_year'],
                        ]);

                        $changes = ActivityLogService::getChanges($period);

                        $period->save();

                        if (!empty($changes)) {
                                ActivityLogService::updated(
                                        ActivityModules::PERIODS,
                                        "Atualizou o período {$period->label}.",
                                        $period,
                                        $changes,
                                );
                        }

                        return $period;
                });
        }

        public function create(array $data, int $universityId): Period
        {
                if (!$universityId) {
                        throw new \RuntimeException('Salvamento inválido');
                }

                return DB::transaction(function () use ($data, $universityId) {
                        $period = Period::create([
                                'academic_year' => $data['academic_year'],
                                'semester' => $data['semester'],
                                'calendar_year' => $data['calendar_year'],
                                'university_id' => $universityId,
                        ]);

                        $changes = ActivityLogService::getCreatedChanges($period);

                        ActivityLogService::created(
                                ActivityModules::PERIODS,
                                "Cadastrou o período {$period->label}.",
                                $period,
                                $changes,
                        );

                        return $period;
                });
        }

        public function delete(Period $period): void
        {
                if ($period->scheduleSlots()->exists()) {
                        throw new \DomainException(
                                'Não é possível excluir este período pois ele possui horários vinculados.'
                        );
                }

                if ($period->studentPeriods()->exists()) {
                        throw new \DomainException(
                                'Não é possível excluir este período pois ele possui alunos vinculados.'
                        );
                }
                
                DB::transaction(function () use ($period) {
                        ActivityLogService::deleted(
                                ActivityModules::PERIODS,
                                "Removeu o período {$period->label}.",
                                $period,
                        );

                        $period->delete();
                });
        }

        public function getPeriods(?int $universityId)
        {
                return Period::query()
                        ->when($universityId, fn($q) => $q->where('university_id', $universityId))
                        ->where('calendar_year', now()->year)
                        ->orderByDesc('calendar_year')
                        ->orderBy('academic_year')
                        ->orderBy('semester')
                        ->get(['id', 'academic_year', 'semester', 'calendar_year'])
                        ->map(fn($period) => [
                                'id' => $period->id,
                                'label' => $period->label,
                        ]);
        }

        public function getPeriodsByClinic(Clinic $clinic, User $user)
        {
                return Period::query()
                        ->where('calendar_year', now()->year)
                        ->whereHas('scheduleSlots', function ($query) use ($clinic, $user) {
                                $query->where('clinic_id', $clinic->id);

                                if (! $user->hasRole(Role::ADMIN)) {
                                        $query->whereHas('responsibles', function ($query) use ($user) {
                                                $query->where('users.id', $user->id);
                                        });
                                }
                        })
                        ->orderByDesc('calendar_year')
                        ->orderBy('academic_year')
                        ->orderBy('semester')
                        ->get([
                                'id',
                                'academic_year',
                                'semester',
                                'calendar_year',
                        ])
                        ->map(fn($period) => [
                                'id' => $period->id,
                                'label' => $period->label,
                        ]);
        }

        public function getIdByUserId(int $userId): ?int
        {
                return StudentPeriod::query()
                        ->current()
                        ->whereHas('student', fn($query) => $query->where('user_id', $userId))
                        ->value('period_id');
        }
}
