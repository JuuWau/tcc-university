<?php

namespace App\Services;

use App\Constants\ActivityActions;
use App\Constants\ActivityLogPrefixes;
use App\Constants\ActivityModules;
use App\Constants\StudentPeriodExitReasons;
use App\Data\Students\StudentAppointmentsFiltersData;
use App\Data\Students\StudentClinicAttendanceFiltersData;
use App\Data\Students\StudentTableFiltersData;
use App\Mail\UserInviteMail;
use App\Models\Address;
use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Period;
use App\Models\User;
use App\Models\Person;
use App\Models\Role;
use App\Models\ScheduleEnrollment;
use App\Models\ScheduleSlot;
use App\Models\Student;
use App\Models\StudentPeriod;
use App\Models\UserActionLog;
use App\Models\UserInvite;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Ramsey\Collection\Collection;

class StudentService
{
        public function all()
        {
                return Student::withTrashed()
                        ->with([
                                'person:id,name,cpf,phone',
                                'user:id,email',
                                'user.invite:id,user_id,used_at,expires_at,token',
                                'periods:id,academic_year,semester,calendar_year',
                        ])
                        ->orderBy('created_at', 'desc')
                        ->get();
        }

        /**
         * @param  'all'|'pending'|'active'|'inactive'  $status
         * @param  'person.name'|'registration'|'created_at'  $sortField
         * @param  'asc'|'desc'  $sortDir
         */
        public function paginate(StudentTableFiltersData $filters): LengthAwarePaginator
        {
                $user = auth()->user();

                $query = Student::withTrashed()
                        ->with([
                                'person:id,name,cpf,phone',
                                'user:id,email',
                                'user.invite',
                                'periods:id,academic_year,semester,calendar_year',
                        ])
                        ->when(
                                $filters->universityId,
                                fn($q) => $q->where('university_id', $filters->universityId)
                        );

                if ($user?->hasRole(Role::PROFESSOR)) {
                        $query->whereNull('students.deleted_at');
                }

                $query->when(
                        $filters->periodId !== null || $filters->calendarYear !== null,
                        fn($q) => $q->whereHas(
                                'currentPeriod',
                                fn($currentPeriod) => $currentPeriod
                                        ->when(
                                                $filters->periodId !== null,
                                                fn($q) => $q->where('period_id', $filters->periodId)
                                        )
                                        ->when($filters->calendarYear !== null, fn($q) => $q->whereHas(
                                                'period',
                                                fn($period) => $period->where('calendar_year', $filters->calendarYear)
                                        ))
                        )
                );

                $query->when($filters->search, function ($query) use ($filters) {
                        $query->where(function ($q) use ($filters) {

                                $q->whereHas('person', function ($person) use ($filters) {
                                        $person->where('name', 'ilike', "%{$filters->search}%")
                                                ->orWhere('phone', 'ilike', "%{$filters->search}%")
                                                ->orWhere('cpf', 'ilike', "%{$filters->search}%");
                                });

                                $q->orWhereHas('user', function ($user) use ($filters) {
                                        $user->where('email', 'ilike', "%{$filters->search}%");
                                });

                                $q->orWhere(
                                        'students.registration',
                                        'ilike',
                                        "%{$filters->search}%"
                                );
                        });
                });

                if ($filters->status === 'pending') {
                        $query->whereNull('students.deleted_at')
                                ->whereHas('user.invite', fn($q) => $q->whereNull('used_at'));
                } elseif ($filters->status === 'active') {
                        $query->whereNull('students.deleted_at')
                                ->where(function ($q) {
                                        $q->whereDoesntHave('user')
                                                ->orWhereDoesntHave('user.invite')
                                                ->orWhereHas('user.invite', fn($q) => $q->whereNotNull('used_at'));
                                });
                } elseif ($filters->status === 'inactive') {
                        $query->whereNotNull('students.deleted_at');
                }

                if ($filters->sortField === 'person.name') {
                        $query->join('people', 'students.person_id', '=', 'people.id')
                                ->orderBy('people.name', $filters->sortDir)
                                ->select('students.*');
                } elseif ($filters->sortField === 'registration') {
                        $query->orderBy('students.registration', $filters->sortDir);
                } else {
                        $query->orderBy('students.created_at', $filters->sortDir)
                                ->orderBy('students.id', $filters->sortDir);
                }

                return $query->paginate($filters->perPage, ['*'], 'page', $filters->page);
        }

        public function find(int $studentId): Student
        {
                return Student::withTrashed()
                        ->with([
                                'person:id,name,cpf,phone,birth_date',
                                'person.address',
                                'user:id,email',
                                'user.invite',
                                'periods:id,academic_year,semester,calendar_year',
                        ])
                        ->findOrFail($studentId);
        }

        public function update(int $studentId, array $data): Student
        {
                return DB::transaction(function () use ($studentId, $data) {
                        $student = Student::withTrashed()
                                ->with(['person', 'person.address', 'user'])
                                ->findOrFail($studentId);

                        $changes = [];

                        if ($student->user) {
                                $student->user->fill([
                                        'email' => $data['email'],
                                ]);

                                $changes = array_merge(
                                        $changes,
                                        ActivityLogService::getChanges($student->user, ActivityLogPrefixes::USER),
                                );

                                $student->user->save();

                                if (!empty($data['password'])) {
                                        $student->user->update([
                                                'password' => Hash::make($data['password']),
                                        ]);

                                        $changes['user.password'] = [
                                                'old' => '********',
                                                'new' => '********',
                                        ];
                                }
                        }

                        if ($student->person) {
                                $personData = [
                                        'cpf' => $data['cpf'],
                                        'phone' => $data['phone'],
                                        'birth_date' => $data['birth_date'],
                                ];

                                if (isset($data['name'])) {
                                        $personData['name'] = $data['name'];
                                }

                                $student->person->fill($personData);

                                $changes = array_merge(
                                        $changes,
                                        ActivityLogService::getChanges($student->person, ActivityLogPrefixes::PERSON),
                                );

                                $student->person->save();

                                $address = $student->person->address()->firstOrNew([
                                        'addressable_id' => $student->person->id,
                                        'addressable_type' => Person::class,
                                ]);

                                $address->fill([
                                        'cep' => $data['cep'],
                                        'street' => $data['street'],
                                        'number' => $data['number'],
                                        'neighborhood' => $data['neighborhood'],
                                        'city' => $data['city'],
                                        'state' => $data['state'],
                                        'complement' => $data['complement'] ?? null,
                                ]);

                                $changes = array_merge(
                                        $changes,
                                        ActivityLogService::getChanges($address, ActivityLogPrefixes::ADDRESS),
                                );

                                $address->save();
                        }

                        if (!empty($changes)) {
                                ActivityLogService::updated(
                                        ActivityModules::STUDENTS,
                                        "Atualizou o aluno '{$student->person->name}'.",
                                        $student,
                                        $changes,
                                );
                        }

                        return $student->fresh([
                                'person',
                                'person.address',
                                'user',
                                'user.invite',
                                'periods',
                        ]);
                });
        }

        public function updateAcademicData(int $studentId, array $data): Student
        {
                return DB::transaction(function () use ($studentId, $data) {
                        $student = Student::withTrashed()
                                ->with(['periods', 'currentPeriod'])
                                ->lockForUpdate()
                                ->findOrFail($studentId);

                        $student->fill([
                                'registration' => $data['registration'],
                        ]);

                        $changes = ActivityLogService::getChanges($student);

                        $currentPeriodId = $student->currentPeriod?->period_id;
                        $newPeriodId = (int) $data['period'];
                        $periodChanged = $currentPeriodId !== $newPeriodId;
                        $exitReason = $data['period_change_reason'] ?? null;

                        if ($periodChanged) {
                                if ($currentPeriodId !== null && $exitReason === null) {
                                        throw ValidationException::withMessages([
                                                'period_change_reason' => 'Selecione o motivo da mudança de período.',
                                        ]);
                                }

                                ActivityLogService::trackBelongsToChange(
                                        $changes,
                                        'period_id',
                                        ActivityLogPrefixes::PERIOD,
                                        Period::class,
                                        $currentPeriodId,
                                        $newPeriodId,
                                        fn (Period $period) => $period->label,
                                );
                                $changes['period_id'] = ['old' => $currentPeriodId, 'new' => $newPeriodId];
                        }

                        if (empty($changes)) {
                                return $student;
                        }

                        $student->save();

                        $changedAt = now();

                        if ($periodChanged && $currentPeriodId !== null) {
                                $enrollments = ScheduleEnrollment::query()
                                        ->with(['slot.clinic', 'slot.period', 'student.person'])
                                        ->where('student_id', $student->id)
                                        ->where('status', ScheduleEnrollment::STATUS_ACTIVE)
                                        ->whereHas('slot', fn (Builder $slots) => $slots
                                                ->where('period_id', $currentPeriodId)
                                                ->startsAfter($changedAt))
                                        ->orderBy('id')
                                        ->lockForUpdate()
                                        ->get();

                                if ($enrollments->isNotEmpty()) {
                                        $appointments = Appointment::query()
                                                ->with('patient')
                                                ->whereIn('schedule_enrollment_id', $enrollments->pluck('id'))
                                                ->whereIn('status', [
                                                        Appointment::STATUS_SCHEDULED,
                                                        Appointment::STATUS_CONFIRMED,
                                                        Appointment::STATUS_WAITING,
                                                        Appointment::STATUS_RESCHEDULED,
                                                ])
                                                ->get();

                                        foreach ($appointments as $appointment) {
                                                $appointment->fill([
                                                        'status' => Appointment::STATUS_CANCELED,
                                                ]);

                                                $appointmentChanges = ActivityLogService::getChanges($appointment);

                                                $appointment->save();

                                                ActivityLogService::updated(
                                                        ActivityModules::APPOINTMENTS,
                                                        "Cancelou o agendamento do paciente '{$appointment->patient?->code} - {$appointment->patient?->name}' ao trocar o período do aluno '{$student->person?->name}'.",
                                                        $student,
                                                        $appointmentChanges,
                                                );
                                        }

                                        foreach ($enrollments as $enrollment) {
                                                $enrollment->fill([
                                                        'status' => ScheduleEnrollment::STATUS_CANCELED,
                                                ]);

                                                $enrollmentChanges = ActivityLogService::getChanges($enrollment);
                                                $slot = $enrollment->slot;
                                                $formattedDate = $slot?->date?->format('d/m/Y');

                                                $enrollment->save();

                                                ActivityLogService::updated(
                                                        ActivityModules::ENROLLMENTS,
                                                        "Cancelou a matrícula do estudante '{$enrollment->student?->person?->name}' na clínica '{$slot?->clinic?->name}', período '{$slot?->period?->label}', no dia {$formattedDate}, por troca de período.",
                                                        $student,
                                                        $enrollmentChanges,
                                                );
                                        }
                                }

                                $changes['period_change_reason'] = ['old' => null, 'new' => StudentPeriodExitReasons::LABELS[$exitReason]];
                                $changes['canceled_enrollment_ids'] = ['old' => [], 'new' => $enrollments->modelKeys()];
                        }

                        if ($periodChanged) {
                                StudentPeriod::query()
                                        ->current()
                                        ->where('student_id', $student->id)
                                        ->update([
                                                'is_current' => false,
                                                'ended_at' => $changedAt->toDateString(),
                                                'exit_reason' => $exitReason,
                                                'updated_at' => $changedAt,
                                        ]);

                                if ($student->periods->contains('id', $newPeriodId)) {
                                        $student->periods()->updateExistingPivot($newPeriodId, [
                                                'is_current' => true,
                                                'ended_at' => null,
                                                'exit_reason' => null,
                                        ]);
                                } else {
                                        $student->periods()->attach($newPeriodId, [
                                                'started_at' => $changedAt->toDateString(),
                                                'is_current' => true,
                                        ]);
                                }
                        }

                        ActivityLogService::updated(
                                ActivityModules::STUDENTS,
                                "Atualizou os dados acadêmicos do aluno '{$student->person->name}'.",
                                $student,
                                $changes,
                        );

                        return $student->fresh([
                                'person',
                                'person.address',
                                'user',
                                'user.invite',
                                'periods',
                        ]);
                });
        }

        public function bulkChangePeriod(array $studentIds, int $periodId, int $universityId, ?string $exitReason = null): void
        {
                DB::transaction(function () use ($studentIds, $periodId, $universityId, $exitReason) {
                        $students = Student::withTrashed()
                                ->where('university_id', $universityId)
                                ->whereIn('id', $studentIds)
                                ->orderBy('id')
                                ->lockForUpdate()
                                ->get();

                        if ($students->count() !== count($studentIds)) {
                                abort(404);
                        }

                        foreach ($students as $student) {
                                $this->updateAcademicData($student->id, [
                                        'registration' => $student->registration,
                                        'period' => $periodId,
                                        'period_change_reason' => $exitReason,
                                ]);
                        }
                });
        }

        public function create(array $data, int $universityId): Student
        {
                return DB::transaction(function () use ($data, $universityId) {
                        $user = User::create([
                                'email' => $data['email'],
                                'university_id' => $universityId,
                                'password' => Hash::make(Str::random(32)),
                        ]);

                        $studentRole = Role::findOrFail(Role::STUDENT);

                        $user->assignRole($studentRole);

                        $person = Person::create([
                                'user_id' => null,
                                'name' => $data['name'],
                                'university_id' => $universityId,
                        ]);

                        $student = Student::create([
                                'person_id' => $person->id,
                                'user_id' => $user->id,
                                'registration' => $data['registration'],
                                'university_id' => $universityId,
                        ]);

                        $student->periods()->attach(
                                $data['period'],
                                [
                                        'started_at' => now(),
                                        'is_current' => true,
                                ]
                        );

                        $changes = [];

                        ActivityLogService::trackRelationChanges(
                                $changes,
                                ActivityLogPrefixes::PERIOD,
                                [],
                                ActivityLogService::getRelationValues(
                                        Period::class,
                                        [$data['period']],
                                        fn(Period $period) =>
                                        $period->label,
                                ),
                        );

                        ActivityLogService::created(
                                ActivityModules::STUDENTS,
                                "Cadastrou o aluno '{$person->name}'.",
                                $student,
                                array_merge(
                                        [
                                                'registration' => [
                                                        'old' => null,
                                                        'new' => $student->registration,
                                                ],
                                                ActivityLogPrefixes::PERSON . '.name' => [
                                                        'old' => null,
                                                        'new' => $person->name,
                                                ],
                                                ActivityLogPrefixes::USER . '.email' => [
                                                        'old' => null,
                                                        'new' => $user->email,
                                                ],
                                        ],
                                        $changes,
                                ),
                        );

                        $invite = UserInvite::create([
                                'user_id' => $user->id,
                                'university_id' => $universityId,
                                'email' => $user->email,
                                'expires_at' => now()->addDays(1),
                                'token' => Str::uuid(),
                        ]);

                        try {
                                Mail::to($user->email)->send(
                                        new UserInviteMail($invite)
                                );
                        } catch (\Throwable $e) {
                                \Log::error('Erro ao enviar convite de aluno', [
                                        'user_id' => $user->id,
                                        'email' => $user->email,
                                        'error' => $e->getMessage(),
                                ]);
                        }

                        return $student->load([
                                'person',
                                'user',
                                'user.invite',
                                'periods',
                        ]);
                });
        }

        public function deactivate(int $studentId, int $performedByUserId, string $reason, ?string $note = null): Student
        {
                return DB::transaction(function () use ($studentId, $performedByUserId, $reason, $note) {
                        $student = Student::with(['user', 'person'])->findOrFail($studentId);

                        $student->delete();

                        if ($student->user) {
                                $student->user->delete();

                                UserInvite::where('user_id', $student->user->id)
                                        ->whereNull('used_at')
                                        ->update([
                                                'expires_at' => now(),
                                        ]);
                        }

                        if ($student->person) {
                                $student->person->delete();
                        }

                        ActivityLogService::deleted(
                                ActivityModules::STUDENTS,
                                "Inativou o aluno '{$student->person->name}'.",
                                $student,
                                [
                                        'reason' => [
                                                'old' => null,
                                                'new' => $reason,
                                        ],
                                        'note' => [
                                                'old' => null,
                                                'new' => $note,
                                        ],
                                ],
                        );

                        return $student->fresh(['person', 'user.invite', 'periods']);
                });
        }

        public function activate(int $studentId, int $performedByUserId, string $reason, ?string $note = null): Student
        {
                return DB::transaction(function () use ($studentId, $performedByUserId, $reason, $note) {
                        $student = Student::withTrashed()
                                ->with([
                                        'user' => fn($q) => $q->withTrashed(),
                                        'person' => fn($q) => $q->withTrashed(),
                                ])
                                ->findOrFail($studentId);

                        $student->restore();

                        if ($student->user) {
                                $student->user->restore();
                        }

                        if ($student->person) {
                                $student->person->restore();
                        }

                        ActivityLogService::updated(
                                ActivityModules::STUDENTS,
                                "Ativou o aluno '{$student->person->name}'.",
                                $student,
                                [
                                        'reason' => [
                                                'old' => null,
                                                'new' => $reason,
                                        ],
                                        'note' => [
                                                'old' => null,
                                                'new' => $note,
                                        ],
                                ],
                        );

                        return $student->fresh(['person', 'user.invite', 'periods']);
                });
        }

        public function destroy(int $studentId): void
        {
                DB::transaction(function () use ($studentId) {
                        $student = Student::withTrashed()
                                ->with([
                                        'user' => fn($q) => $q->withTrashed(),
                                        'person' => fn($q) => $q->withTrashed(),
                                ])
                                ->findOrFail($studentId);

                        ActivityLogService::deleted(
                                ActivityModules::STUDENTS,
                                "Removeu o aluno '{$student->person->name}'.",
                                $student,
                        );

                        if ($student->user) {
                                UserInvite::where('user_id', $student->user->id)
                                        ->whereNull('used_at')
                                        ->delete();

                                $student->user->forceDelete();
                        }

                        if ($student->person) {
                                $student->person->forceDelete();
                        }

                        $student->periods()->detach();

                        $student->forceDelete();
                });
        }

        public function resendInvite(int $studentId): void
        {
                $student = Student::with(['user', 'user.invite'])->findOrFail($studentId);

                if (!$student->user) {
                        return;
                }

                $invite = UserInvite::where('user_id', $student->user->id)
                        ->whereNull('used_at')
                        ->latest('created_at')
                        ->first();

                if (!$invite) {
                        $invite = UserInvite::create([
                                'user_id' => $student->user->id,
                                'university_id' => $student->university_id,
                                'email' => $student->user->email,
                                'expires_at' => now()->addDays(1),
                                'token' => Str::uuid(),
                        ]);
                }

                Mail::to($student->user->email)->send(
                        new UserInviteMail($invite)
                );

                ActivityLogService::updated(
                        ActivityModules::STUDENTS,
                        "Reenviou o convite do aluno '{$student->person?->name}'.",
                        $student,
                );
        }

        public function options(int $periodId, int $universityId)
        {
                return Student::query()
                        ->with([
                                'person:id,name',
                        ])
                        ->where('university_id', $universityId)
                        ->whereHas('currentPeriod', fn (Builder $query) => $query->where('period_id', $periodId))
                        ->orderBy('registration')
                        ->get([
                                'id',
                                'registration',
                                'person_id',
                        ])
                        ->map(function ($student) {
                                return [
                                        'value' => $student->id,
                                        'label' => "{$student->registration} - {$student->person?->name}",
                                ];
                        })
                        ->values();
        }

        public function getOptionsByUniversity(?int $universityId)
        {
                return Student::query()
                        ->when(
                                $universityId,
                                fn($query) => $query->where(
                                        'university_id',
                                        $universityId
                                )
                        )
                        ->with('person:id,name')
                        ->orderBy('id')
                        ->get();
        }

        public function availableClinics(int $studentId)
        {
                $student = Student::query()
                        ->with([
                                'periods' => fn($query) => $query->wherePivot('is_current', true),
                        ])
                        ->findOrFail($studentId);

                $periodIds = $student->periods
                        ->pluck('id');

                return Clinic::query()
                        ->whereHas('scheduleSlots', function ($query) use ($periodIds) {
                                $query->whereIn('period_id', $periodIds);
                        })
                        ->orderBy('name')
                        ->get([
                                'id',
                                'name',
                        ]);
        }

        public function schedule(int $studentId, int $clinicId,): array
        {
                $student = Student::query()
                        ->with('periods')
                        ->findOrFail($studentId);

                $periodIds = $student->periods
                        ->pluck('id');

                $slots = ScheduleSlot::query()
                        ->with([
                                'enrollments' => function ($query) use ($studentId) {
                                        $query->where('student_id', $studentId)
                                                ->where('status', 'active');
                                }
                        ])
                        ->where('clinic_id', $clinicId)
                        ->whereIn('period_id', $periodIds)
                        ->whereHas('enrollments', function ($query) use ($studentId) {
                                $query->where('student_id', $studentId)
                                        ->where('status', 'active');
                        })
                        ->orderBy('date')
                        ->orderBy('start_time')
                        ->get();

                $openDays = $slots
                        ->pluck('date')
                        ->map(fn($date) => $date->format('Y-m-d'))
                        ->unique()
                        ->values();

                return [
                        'open_days' => $openDays,
                        'events' => $slots,
                ];
        }

        public function patients(int $studentId)
        {
                return Student::query()
                        ->findOrFail($studentId)
                        ->patients()
                        ->orderBy('name')
                        ->get();
        }

        public function paginateClinicAttendance(Student $student, StudentClinicAttendanceFiltersData $filters): LengthAwarePaginator
        {
                $currentPeriodId = $student->currentPeriod()->value('period_id');
                $periodHistory = $this->clinicPeriodHistory($student, $currentPeriodId);
                $transferCanceledIds = array_merge(...array_column($periodHistory, 'canceled_enrollment_ids'));

                $enrollmentsByDay = ScheduleSlot::query()
                        ->join('schedule_enrollments', 'schedule_enrollments.schedule_slot_id', '=', 'schedule_slots.id')
                        ->where('schedule_slots.university_id', $student->university_id)
                        ->where('schedule_enrollments.student_id', $student->id)
                        ->whereNull('schedule_enrollments.deleted_at')
                        ->where(fn (Builder $query) => $query
                                ->where('schedule_enrollments.status', '!=', ScheduleEnrollment::STATUS_CANCELED)
                                ->orWhereIntegerInRaw('schedule_enrollments.id', $transferCanceledIds))
                        ->select('schedule_slots.clinic_id', 'schedule_slots.period_id', 'schedule_slots.date')
                        ->selectRaw('MAX(CASE WHEN schedule_enrollments.status != ? THEN 1 ELSE 0 END) AS enrolled', [ScheduleEnrollment::STATUS_CANCELED])
                        ->selectRaw('MAX(CASE WHEN schedule_enrollments.status = ? THEN 1 ELSE 0 END) AS attended', [ScheduleEnrollment::STATUS_ATTENDED])
                        ->selectRaw('MAX(CASE WHEN schedule_enrollments.status = ? THEN 1 ELSE 0 END) AS missed', [ScheduleEnrollment::STATUS_MISSED])
                        ->groupBy('schedule_slots.clinic_id', 'schedule_slots.period_id', 'schedule_slots.date');

                $enrollmentsByClinic = DB::query()->fromSub($enrollmentsByDay, 'enrolled_days')
                        ->select('clinic_id', 'period_id')
                        ->selectRaw('SUM(enrolled) AS enrolled_days, SUM(attended) AS attended_days')
                        ->selectRaw('COUNT(*) - SUM(enrolled) AS canceled_days_by_period_change')
                        ->selectRaw('SUM(CASE WHEN attended = 0 THEN missed ELSE 0 END) AS missed_days')
                        ->groupBy('clinic_id', 'period_id');

                $openDays = ScheduleSlot::query()
                        ->where('schedule_slots.university_id', $student->university_id)
                        ->whereColumn('schedule_slots.clinic_id', 'clinic_periods.clinic_id')
                        ->whereColumn('schedule_slots.period_id', 'clinic_periods.period_id')
                        ->selectRaw('COUNT(DISTINCT schedule_slots.date)');

                $clinics = DB::query()->fromSub($enrollmentsByClinic, 'clinic_periods')
                        ->join('clinics', 'clinics.id', '=', 'clinic_periods.clinic_id')
                        ->join('periods', 'periods.id', '=', 'clinic_periods.period_id')
                        ->where('clinics.university_id', $student->university_id)
                        ->where('periods.university_id', $student->university_id)
                        ->select('clinic_periods.*', 'clinics.name as clinic_name', 'periods.academic_year', 'periods.calendar_year', 'periods.semester')
                        ->selectRaw('CASE WHEN clinic_periods.period_id = ? THEN 1 ELSE 0 END AS is_current_period', [$currentPeriodId])
                        ->selectSub($openDays, 'open_days')
                        ->orderByDesc('is_current_period')
                        ->orderByDesc('periods.calendar_year')
                        ->orderByDesc('periods.semester')
                        ->orderByDesc('periods.academic_year')
                        ->orderBy('clinics.name')
                        ->orderBy('clinic_periods.clinic_id')
                        ->orderByDesc('clinic_periods.period_id')
                        ->paginate($filters->perPage, ['*'], 'page', $filters->page);

                foreach ($clinics->items() as $clinic) {
                        $clinic->period_ended_on = $periodHistory[$clinic->period_id]['ended_on'] ?? null;
                        $clinic->period_exit_reason = $periodHistory[$clinic->period_id]['exit_reason'] ?? null;
                }

                return $clinics;
        }

        /** @return array<int, array{ended_on: ?string, exit_reason: ?string, canceled_enrollment_ids: list<int>}> */
        private function clinicPeriodHistory(Student $student, ?int $currentPeriodId): array
        {
                $periods = $student->periods()->withTrashed()->get();
                if ($periods->isEmpty()) {
                        return [];
                }

                $periodChange = ActivityLogPrefixes::PERIOD;
                $logs = ActivityLog::query()
                        ->where('model_type', $student->getMorphClass())
                        ->where('model_id', $student->id)
                        ->where('module', ActivityModules::STUDENTS)
                        ->where('action', ActivityActions::UPDATE)
                        ->where(fn (Builder $query) => $query
                                ->whereNotNull('changes->period_id->old')
                                ->orWhereNotNull("changes->{$periodChange}->old"))
                        ->orderBy('id')
                        ->get(['created_at', 'changes']);

                $periodLogs = [];
                $legacyExitDates = [];
                $canceledEnrollments = [];
                foreach ($logs as $log) {
                        $oldPeriodId = $log->changes['period_id']['old'] ?? null;
                        if ($oldPeriodId !== null) {
                                $periodLogs[$oldPeriodId] = $log;
                                $canceledEnrollments[$oldPeriodId] = array_merge(
                                        $canceledEnrollments[$oldPeriodId] ?? [],
                                        $log->changes['canceled_enrollment_ids']['new'] ?? [],
                                );
                                continue;
                        }

                        $oldLabel = $log->changes[$periodChange]['old'][0] ?? null;
                        if ($oldLabel !== null && $oldLabel !== ($log->changes[$periodChange]['new'][0] ?? null)) {
                                $legacyExitDates[$oldLabel] = $log->created_at?->toDateString();
                        }
                }

                $history = [];
                foreach ($periods as $period) {
                        $log = $periodLogs[$period->id] ?? null;
                        $isCurrent = $period->id === $currentPeriodId;
                        $endedOn = $period->pivot->ended_at !== null
                                ? Carbon::parse($period->pivot->ended_at)->toDateString()
                                : ($log?->created_at?->toDateString() ?? $legacyExitDates[$period->label] ?? null);

                        $history[$period->id] = [
                                'ended_on' => $isCurrent ? null : $endedOn,
                                'exit_reason' => $isCurrent ? null : $period->pivot->exit_reason,
                                'canceled_enrollment_ids' => $canceledEnrollments[$period->id] ?? [],
                        ];
                }

                return $history;
        }

        /** @return array<string, LengthAwarePaginator> */
        public function appointments(StudentAppointmentsFiltersData $filters): array
        {
                $relations = [
                        'patient',
                        'procedure',
                        'enrollment.slot.clinic',
                        'enrollment.slot.period',
                        'enrollment.slot.responsibles.person',
                ];

                $upcomingStatuses = [
                        Appointment::STATUS_SCHEDULED,
                        Appointment::STATUS_CONFIRMED,
                        Appointment::STATUS_WAITING,
                ];

                $appointments = Appointment::query()
                        ->with($relations)
                        ->where('student_id', $filters->studentId);
                $now = now();
                $pages = [];

                if ($filters->section === null || $filters->section === 'upcoming') {
                        $pages['upcoming'] = (clone $appointments)
                                ->where('scheduled_start_at', '>=', $now)
                                ->whereIn('status', $upcomingStatuses)
                                ->orderBy('scheduled_start_at')
                                ->orderBy('id')
                                ->paginate($filters->perPage, ['*'], 'page', $filters->page);
                }

                if ($filters->section === null || $filters->section === 'completed') {
                        $pages['completed'] = $appointments
                                ->where(function (Builder $query) use ($upcomingStatuses, $now) {
                                        $query->where('scheduled_start_at', '<', $now)
                                                ->orWhereNotIn('status', $upcomingStatuses);
                                })
                                ->orderByDesc('scheduled_start_at')
                                ->orderByDesc('id')
                                ->paginate($filters->perPage, ['*'], 'page', $filters->page);
                }

                return $pages;
        }
}
