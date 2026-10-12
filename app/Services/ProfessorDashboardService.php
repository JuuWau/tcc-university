<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\ScheduleEnrollment;
use App\Models\ScheduleSlot;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ProfessorDashboardService
{
    private const UPCOMING_LIMIT = 5;

    public function professor(User $user): array
    {
        $todaySlots = $this->professorSlotsQuery($user)
            ->whereDate('date', today())
            ->with([
                'clinic:id,name',
                'clinic.specialties',
                'period:id,academic_year,semester,calendar_year',
                'enrollments.student.person:id,name',
                'enrollments.appointments' => function ($query) {
                    $query
                        ->where('status', '!=', Appointment::STATUS_CANCELED)
                        ->with([
                            'patient:id,name',
                            'student.person:id,name',
                        ])
                        ->orderBy('scheduled_start_at');
                },
            ])
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $sessions = $todaySlots
            ->map(fn (ScheduleSlot $slot) => $this->mapTodaySession($slot, $user))
            ->values();

        $upcoming = $this->professorSlotsQuery($user)
            ->whereDate('date', '>', today())
            ->with([
                'clinic:id,name',
                'period:id,academic_year,semester,calendar_year',
            ])
            ->orderBy('date')
            ->orderBy('start_time')
            ->orderBy('id')
            ->limit(self::UPCOMING_LIMIT)
            ->get()
            ->map(fn (ScheduleSlot $slot) => $this->mapUpcomingSession($slot))
            ->values();

        return [
            'summary' => [
                'clinics_today' => $sessions->count(),
                'appointments_today' => $sessions->sum('appointments_count'),
            ],
            'can_open_attendance' => $user->can('attendance.view'),
            'today_sessions' => $sessions,
            'upcoming_sessions' => $upcoming,
        ];
    }

    private function professorSlotsQuery(User $user): Builder
    {
        return ScheduleSlot::query()
            ->where('university_id', $user->university_id)
            ->whereHas(
                'responsibles',
                fn (Builder $query) => $query->where('users.id', $user->id)
            );
    }

    private function mapTodaySession(ScheduleSlot $slot, User $user): array
    {
        $appointments = $this->validAppointments($slot);

        $studentsCount = $slot->enrollments
            ->where('status', '!=', ScheduleEnrollment::STATUS_CANCELED)
            ->unique('student_id')
            ->count();

        return [
            'id' => $slot->id,
            'clinic_id' => $slot->clinic_id,
            'period_id' => $slot->period_id,
            'date' => $slot->date?->format('Y-m-d'),
            'start_time' => $this->formatTime($slot->start_time),
            'end_time' => $this->formatTime($slot->end_time),
            'clinic' => $slot->clinic?->name,
            'period' => $this->periodLabel($slot),
            'specialties' => $slot->clinic?->specialties
                ?->pluck('name')
                ->filter()
                ->values()
                ->all() ?? [],
            'appointments_count' => $appointments->count(),
            'students_count' => $studentsCount,
            'can_open_attendance' => $user->can('attendance.view'),
            'appointments' => $appointments
                ->map(fn (Appointment $appointment) => [
                    'id' => $appointment->id,
                    'patient' => $appointment->patient?->name,
                    'student' => $appointment->student?->person?->name,
                    'scheduled_start_at' => $appointment->scheduled_start_at?->toIso8601String(),
                    'scheduled_end_at' => $appointment->scheduled_end_at?->toIso8601String(),
                    'status' => $appointment->status,
                ])
                ->values()
                ->all(),
        ];
    }

    private function mapUpcomingSession(ScheduleSlot $slot): array
    {
        return [
            'id' => $slot->id,
            'clinic_id' => $slot->clinic_id,
            'period_id' => $slot->period_id,
            'date' => $slot->date?->format('Y-m-d'),
            'start_time' => $this->formatTime($slot->start_time),
            'end_time' => $this->formatTime($slot->end_time),
            'clinic' => $slot->clinic?->name,
            'period' => $this->periodLabel($slot),
        ];
    }

    private function validAppointments(ScheduleSlot $slot): Collection
    {
        return $slot->enrollments
            ->flatMap(fn (ScheduleEnrollment $enrollment) => $enrollment->appointments)
            ->unique('id')
            ->sortBy('scheduled_start_at')
            ->values();
    }

    private function periodLabel(ScheduleSlot $slot): ?string
    {
        if (! $slot->period) {
            return null;
        }

        return "{$slot->period->academic_year}º ano {$slot->period->semester}º semestre de {$slot->period->calendar_year}";
    }

    private function formatTime(mixed $time): ?string
    {
        if ($time === null || $time === '') {
            return null;
        }

        return substr((string) $time, 0, 5);
    }
}
