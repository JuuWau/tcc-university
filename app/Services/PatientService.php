<?php

namespace App\Services;

use App\Constants\ActivityLogPrefixes;
use App\Constants\ActivityModules;
use App\Data\Patients\PatientSchedulesFiltersData;
use App\Data\Patients\PatientTableFiltersData;
use App\Data\PrePatients\PrePatientClinicsTableFiltersData;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\ClinicWaitingList;
use App\Models\Patient;
use App\Models\Period;
use App\Models\PrePatient;
use App\Models\PrePatientClinic;
use App\Models\Role;
use App\Models\ScheduleEnrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as Collec;
use Carbon\Carbon;

class PatientService
{
        /**
         * @param  'all'|'ativo'|'inativo'|'tratamento'|'pausa_tratamento'|'abandono'|'concluido'|'transferencia'  $status
         * @param  'name'|'email'|'created_at'  $sortField
         * @param  'asc'|'desc'  $sortDir
         */
        public function paginate(PatientTableFiltersData $filters, User $user): LengthAwarePaginator
        {
                $query = Patient::query()
                        ->with(['students.person', 'address'])
                        ->when(
                                $filters->universityId,
                                fn($q) => $q->where('university_id', $filters->universityId)
                        );

                if ($user->hasRole(Role::STUDENT)) {
                        $query->whereHas('students', function ($query) use ($user) {
                                $query->where(
                                        'students.id',
                                        $user->student->id
                                );
                        });
                }

                $query->when($filters->search, function ($query) use ($filters) {
                        $query->where(function ($q) use ($filters) {
                                $q->where('patients.name', 'ilike', "%{$filters->search}%")
                                        ->orWhere('patients.email', 'ilike', "%{$filters->search}%")
                                        ->orWhere('patients.phone', 'ilike', "%{$filters->search}%")
                                        ->orWhere('patients.code', 'ilike', "%{$filters->search}%");
                        });
                });

                $query->whereNull('patients.deleted_at');

                if (
                        $filters->status !== 'all' &&
                        in_array($filters->status, Patient::statuses(), true)
                ) {
                        $query->where('patients.status', $filters->status);
                }

                if ($filters->sortField === 'name') {
                        $query->orderBy('name', $filters->sortDir);
                } elseif ($filters->sortField === 'email') {
                        $query->orderBy('email', $filters->sortDir);
                } else {
                        $query->orderBy('created_at', $filters->sortDir)
                                ->orderBy('id', $filters->sortDir);
                }

                return $query->paginate(
                        $filters->perPage,
                        ['*'],
                        'page',
                        $filters->page
                );
        }

        public function find(int $id, ?int $universityId = null): Patient
        {
                return Patient::withTrashed()
                        ->with(['students.person', 'address'])
                        ->when(
                                $universityId,
                                fn($q) => $q->where('university_id', $universityId)
                        )
                        ->findOrFail($id);
        }

        public function create(array $data, int $universityId): Patient
        {
                if (! $universityId) {
                        throw new \RuntimeException('Universidade inválida');
                }

                return DB::transaction(function () use ($data, $universityId) {

                        $patient = Patient::create([
                                'university_id' => $universityId,
                                'name' => $data['name'],
                                'cpf' => $data['cpf'] ?? null,
                                'birth_date' => $data['birth_date'] ?? null,
                                'phone' => $data['phone'] ?? null,
                                'email' => $data['email'] ?? null,
                                'status' => $data['status'] ?? Patient::STATUS_ATIVO,
                                'code' => $data['code'],
                                'patient_type' => $data['patient_type'],
                                'biological_sex' => $data['biological_sex']
                        ]);

                        $changes = ActivityLogService::getCreatedChanges($patient);

                        if (! empty($data['student_ids'])) {

                                $patient->students()->attach(
                                        collect($data['student_ids'])
                                                ->mapWithKeys(fn($id) => [
                                                        $id => [
                                                                'created_at' => now(),
                                                                'updated_at' => now(),
                                                        ]
                                                ])
                                                ->toArray()
                                );

                                ActivityLogService::trackRelationChanges(
                                        $changes,
                                        ActivityLogPrefixes::STUDENT,
                                        [],
                                        ActivityLogService::getRelationValues(
                                                Student::class,
                                                $data['student_ids'],
                                                fn(Student $student) => $student->person->name,
                                        ),
                                );
                        }

                        $addressData = [
                                'cep' => $data['cep'] ?? null,
                                'street' => $data['street'] ?? null,
                                'number' => $data['number'] ?? null,
                                'neighborhood' => $data['neighborhood'] ?? null,
                                'city' => $data['city'] ?? null,
                                'state' => $data['state'] ?? null,
                                'complement' => $data['complement'] ?? null,
                        ];

                        $hasAddress = collect($addressData)->filter()->isNotEmpty();

                        if ($hasAddress) {
                                $address = $patient->address()->create($addressData);

                                $changes = array_merge(
                                        $changes,
                                        ActivityLogService::getCreatedChanges(
                                                $address,
                                                ActivityLogPrefixes::ADDRESS,
                                        ),
                                );
                        }

                        ActivityLogService::created(
                                ActivityModules::PATIENTS,
                                "Cadastrou o paciente '{$patient->name}'.",
                                $patient,
                                $changes,
                        );

                        return $patient->load([
                                'students.person',
                                'address',
                        ]);
                });
        }

        public function update(int $id, array $data, ?int $universityId = null): Patient
        {
                $patient = DB::transaction(function () use ($id, $data, $universityId) {
                        $patient = Patient::withTrashed()
                                ->when($universityId, fn($q) => $q->where('university_id', $universityId))
                                ->lockForUpdate()
                                ->findOrFail($id);

                        $patient->fill([
                                'name' => $data['name'] ?? $patient->name,
                                'email' => $data['email'] ?? $patient->email,
                                'phone' => $data['phone'] ?? $patient->phone,
                                'cpf' => $data['cpf'] ?? $patient->cpf,
                                'birth_date' => $data['birth_date'] ?? $patient->birth_date,
                                'patient_type' => $data['patient_type'] ?? $patient->patient_type,
                                'status' => array_key_exists('status', $data)
                                        && in_array($data['status'], Patient::statuses(), true)
                                        ? $data['status']
                                        : $patient->status,
                                'biological_sex' => $data['biological_sex'],
                        ]);

                        $this->assertCanChangeStatus($patient);

                        $changes = ActivityLogService::getChanges($patient);

                        $address = $patient->address()->firstOrNew();

                        $address->fill([
                                'cep' => $data['cep'] ?? null,
                                'street' => $data['street'] ?? null,
                                'number' => $data['number'] ?? null,
                                'neighborhood' => $data['neighborhood'] ?? null,
                                'city' => $data['city'] ?? null,
                                'state' => $data['state'] ?? null,
                                'complement' => $data['complement'] ?? null,
                        ]);

                        $changes = array_merge(
                                $changes,
                                $address->exists
                                        ? ActivityLogService::getChanges(
                                                $address,
                                                ActivityLogPrefixes::ADDRESS,
                                        )
                                        : ActivityLogService::getCreatedChanges(
                                                $address,
                                                ActivityLogPrefixes::ADDRESS,
                                        ),
                        );

                        if (empty($changes)) {
                                return $patient;
                        }

                        $patient->save();
                        $address->save();

                        ActivityLogService::updated(
                                ActivityModules::PATIENTS,
                                "Atualizou o paciente '{$patient->name}'.",
                                $patient,
                                $changes,
                        );

                        return $patient;
                });

                return $patient->fresh([
                        'students.person',
                        'address',
                ]);
        }

        public function deactivate(int $id, ?int $universityId = null): void
        {
                DB::transaction(function () use ($id, $universityId) {
                        $patient = Patient::when($universityId, fn($q) => $q->where('university_id', $universityId))
                                ->lockForUpdate()
                                ->findOrFail($id);

                        $patient->fill([
                                'status' => Patient::STATUS_INATIVO,
                        ]);

                        $this->assertCanChangeStatus($patient);

                        $changes = ActivityLogService::getChanges($patient);

                        if (empty($changes)) {
                                return;
                        }

                        $patient->save();

                        ActivityLogService::updated(
                                ActivityModules::PATIENTS,
                                "Inativou o paciente '{$patient->name}'.",
                                $patient,
                                $changes,
                        );
                });
        }

        private function assertCanChangeStatus(Patient $patient): void
        {
                if (!$patient->isDirty('status') || $patient->status !== Patient::STATUS_INATIVO) {
                        return;
                }

                if ($patient->appointments()
                        ->whereIn('status', Appointment::pendingStatuses())
                        ->where('scheduled_end_at', '>', now())
                        ->exists()) {
                        throw ValidationException::withMessages([
                                'status' => 'Não é possível inativar o paciente enquanto houver agendamentos pendentes. Resolva esses agendamentos antes de inativar.',
                        ]);
                }
        }

        public function activate(int $id, ?int $universityId = null): void
        {
                DB::transaction(function () use ($id, $universityId) {
                        $patient = Patient::withTrashed()
                                ->when($universityId, fn($q) => $q->where('university_id', $universityId))
                                ->lockForUpdate()
                                ->findOrFail($id);

                        $patient->fill([
                                'status' => Patient::STATUS_ATIVO,
                        ]);

                        $changes = ActivityLogService::getChanges($patient);

                        if ($patient->trashed()) {
                                $prePatient = $patient->prePatient;

                                if ($prePatient && $prePatient->status !== PrePatient::STATUS_CONVERTED) {
                                        throw ValidationException::withMessages([
                                                'patient' => 'A conversão deste pré-paciente foi desfeita. Converta o pré-paciente novamente para recuperar o cadastro.',
                                        ]);
                                }

                                $changes['deleted_at'] = ['old' => $patient->deleted_at, 'new' => null];
                                $patient->restore();
                        } elseif ($changes !== []) {
                                $patient->save();
                        }

                        if (empty($changes)) {
                                return;
                        }

                        ActivityLogService::updated(
                                ActivityModules::PATIENTS,
                                "Ativou o paciente '{$patient->name}'.",
                                $patient,
                                $changes,
                        );
                });
        }

        public function updateStudentData(int $id, array $studentIds, string $status, string $code, ?int $universityId = null): Patient
        {
                if (! in_array($status, Patient::statuses(), true)) {
                        throw new \InvalidArgumentException('Status inválido');
                }

                $patient = DB::transaction(function () use ($id, $studentIds, $status, $code, $universityId) {
                        $patient = Patient::when($universityId, fn($q) => $q->where('university_id', $universityId))
                                ->lockForUpdate()
                                ->findOrFail($id);

                        $patient->fill([
                                'status' => $status,
                                'code' => $code,
                        ]);

                        $this->assertCanChangeStatus($patient);

                        $changes = ActivityLogService::getChanges($patient);

                        ActivityLogService::trackRelationChanges(
                                $changes,
                                ActivityLogPrefixes::STUDENT,
                                $patient->students
                                        ->map(fn(Student $student) => $student->person->name)
                                        ->sort()
                                        ->values()
                                        ->toArray(),
                                ActivityLogService::getRelationValues(
                                        Student::class,
                                        $studentIds,
                                        fn(Student $student) => $student->person->name,
                                ),
                        );

                        if (empty($changes)) {
                                return $patient;
                        }

                        $patient->save();

                        $currentIds = $patient->students()
                                ->pluck('students.id')
                                ->toArray();

                        $toRemove = array_diff($currentIds, $studentIds);
                        $toAdd = array_diff($studentIds, $currentIds);

                        if (!empty($toRemove)) {
                                DB::table('patient_students')
                                        ->where('patient_id', $patient->id)
                                        ->whereIn('student_id', $toRemove)
                                        ->update([
                                                'deleted_at' => now(),
                                                'updated_at' => now(),
                                        ]);
                        }

                        foreach ($toAdd as $studentId) {
                                $existing = DB::table('patient_students')
                                        ->where('patient_id', $patient->id)
                                        ->where('student_id', $studentId)
                                        ->first();

                                if ($existing) {
                                        DB::table('patient_students')
                                                ->where('patient_id', $patient->id)
                                                ->where('student_id', $studentId)
                                                ->update([
                                                        'deleted_at' => null,
                                                        'updated_at' => now(),
                                                ]);
                                } else {
                                        DB::table('patient_students')
                                                ->insert([
                                                        'patient_id' => $patient->id,
                                                        'student_id' => $studentId,
                                                        'created_at' => now(),
                                                        'updated_at' => now(),
                                                ]);
                                }
                        }

                        ActivityLogService::updated(
                                ActivityModules::PATIENTS,
                                "Atualizou os dados acadêmicos do paciente '{$patient->name}'.",
                                $patient,
                                $changes,
                        );

                        return $patient;
                });

                return $patient->fresh([
                        'students.person',
                        'address',
                ]);
        }

        public function destroy(int $id, ?int $universityId = null): void
        {
                DB::transaction(function () use ($id, $universityId) {
                        $patient = Patient::when($universityId, fn($q) => $q->where('university_id', $universityId))
                                ->lockForUpdate()
                                ->findOrFail($id);

                        if ($patient->appointments()->withTrashed()->exists()
                                || $patient->evaluations()->withTrashed()->exists()
                                || $patient->patientStudents()->exists()
                                || $this->hasActiveClinicLink($patient)) {
                                throw ValidationException::withMessages([
                                        'patient' => 'Não é possível excluir este paciente porque ele já possui vínculos. Para preservar o histórico, apenas deixe o cadastro inativo.',
                                ]);
                        }

                        ActivityLogService::deleted(
                                ActivityModules::PATIENTS,
                                "Excluiu o paciente '{$patient->code} - {$patient->name}'.",
                                $patient,
                                ActivityLogService::getCreatedChanges($patient),
                        );

                        $patient->delete();
                });
        }

        private function hasActiveClinicLink(Patient $patient): bool
        {
                foreach ([ClinicWaitingList::query(), PrePatientClinic::query()] as $query) {
                        if (Schema::hasColumn($query->getModel()->getTable(), 'patient_id')
                                && (clone $query)->where('patient_id', $patient->id)->exists()) {
                                return true;
                        }

                        if ($patient->pre_patient_id && $query->where('pre_patient_id', $patient->pre_patient_id)->exists()) {
                                return true;
                        }
                }

                return false;
        }

        public function paginateClinics(Patient $patient, PrePatientClinicsTableFiltersData $filters): LengthAwarePaginator
        {

                if ($filters->status === 'waiting') {
                        $query = ClinicWaitingList::query()
                                ->with('clinic');
                } else {
                        $query = PrePatientClinic::query()
                                ->with('clinic');
                }

                $query->where(
                        'patient_id',
                        $patient->id
                );

                $query->orderBy(
                        'created_at',
                        'asc'
                );

                return $query->paginate(
                        $filters->perPage,
                        ['*'],
                        'page',
                        $filters->page
                );
        }

        public function removeEnrollment(Patient $patient, Clinic $clinic): void
        {
                DB::transaction(function () use ($patient, $clinic) {
                        $enrollment = PrePatientClinic::query()
                                ->where('patient_id', $patient->id)
                                ->where('clinic_id', $clinic->id)
                                ->firstOrFail();

                        $changes = [];

                        ActivityLogService::trackRelationChanges(
                                $changes,
                                ActivityLogPrefixes::CLINIC,
                                [
                                        $clinic->name,
                                ],
                                [],
                        );

                        ActivityLogService::deleted(
                                ActivityModules::PATIENTS,
                                "Removeu a matrícula do paciente {$patient->code} - {$patient->name} da clínica '{$clinic->name}'.",
                                $patient,
                                $changes,
                        );

                        $enrollment->delete();
                });
        }

        public function enrollClinic(Clinic $clinic, int $patientId): PrePatientClinic
        {
                return DB::transaction(function () use ($clinic, $patientId) {
                        $patient = Patient::query()->lockForUpdate()->findOrFail($patientId);

                        if (
                                PrePatientClinic::where('clinic_id', $clinic->id)
                                ->where('patient_id', $patientId)
                                ->exists()
                        ) {
                                throw new \Exception(
                                        'Paciente já está inscrito nesta clínica.'
                                );
                        }

                        $patientClinic = PrePatientClinic::create([
                                'clinic_id' => $clinic->id,
                                'patient_id' => $patientId,
                                'enrolled_at' => now(),
                        ]);

                        ClinicWaitingList::where('clinic_id', $clinic->id)
                                ->where('patient_id', $patientId)
                                ->delete();

                        $changes = ActivityLogService::getCreatedChanges($patientClinic);

                        ActivityLogService::trackRelationChanges(
                                $changes,
                                ActivityLogPrefixes::CLINIC,
                                [],
                                [$clinic->name],
                        );

                        ActivityLogService::created(
                                ActivityModules::PATIENTS,
                                "Inscreveu o paciente {$patient->code} - {$patient->name} na clínica '{$clinic->name}'.",
                                $patient,
                                $changes,
                        );

                        return $patientClinic;
                });
        }

        public function addToWaitingList(Clinic $clinic, array $data): ClinicWaitingList
        {
                return DB::transaction(function () use ($clinic, $data) {
                        $patient = Patient::query()->lockForUpdate()->findOrFail($data['patient_id']);

                        if (
                                ClinicWaitingList::query()
                                ->where('clinic_id', $clinic->id)
                                ->where('patient_id', $data['patient_id'])
                                ->exists()
                        ) {
                                throw new \Exception(
                                        'Paciente já está na lista de espera desta clínica.'
                                );
                        }

                        if (
                                PrePatientClinic::query()
                                ->where('clinic_id', $clinic->id)
                                ->where('patient_id', $data['patient_id'])
                                ->exists()
                        ) {
                                throw new \Exception(
                                        'Paciente já está inscrito nesta clínica.'
                                );
                        }

                        $waitingList = ClinicWaitingList::create([
                                'clinic_id' => $clinic->id,
                                'patient_id' => $data['patient_id'],
                                'enrolled_at' => now(),
                        ]);

                        $changes = ActivityLogService::getCreatedChanges($waitingList);

                        ActivityLogService::trackRelationChanges(
                                $changes,
                                ActivityLogPrefixes::CLINIC,
                                [],
                                [$clinic->name],
                        );

                        ActivityLogService::created(
                                ActivityModules::PATIENTS,
                                "Adicionou o paciente {$patient->code} - {$patient->name} à lista de espera da clínica '{$clinic->name}'.",
                                $patient,
                                $changes,
                        );

                        return $waitingList;
                });
        }

        public function availableClinics(Patient $patient): Collec
        {
                $enrolledClinicIds = PrePatientClinic::query()
                        ->where('patient_id', $patient->id)
                        ->pluck('clinic_id');

                $waitingClinicIds = ClinicWaitingList::query()
                        ->where('patient_id', $patient->id)
                        ->pluck('clinic_id');

                $blockedClinicIds = $enrolledClinicIds
                        ->merge($waitingClinicIds)
                        ->unique();

                return Clinic::query()
                        ->when(
                                $blockedClinicIds->isNotEmpty(),
                                fn($query) => $query->whereNotIn(
                                        'id',
                                        $blockedClinicIds
                                )
                        )
                        ->orderBy('name')
                        ->get()
                        ->map(fn(Clinic $clinic) => [
                                'label' => $clinic->name,
                                'value' => $clinic->id,
                        ]);
        }

        /** @return array<string, LengthAwarePaginator> */
        public function paginateSchedules(PatientSchedulesFiltersData $filters): array
        {
                $relations = [
                        'student.person',
                        'procedure',
                        'enrollment.slot.clinic',
                        'enrollment.slot.period',
                        'enrollment.slot.responsibles.person',
                ];

                $upcomingStatuses = [
                        Appointment::STATUS_SCHEDULED,
                        Appointment::STATUS_CONFIRMED,
                ];

                $appointments = Appointment::query()
                        ->with($relations)
                        ->where('patient_id', $filters->patientId);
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
                                ->where(function ($query) use ($upcomingStatuses, $now) {
                                        $query->where('scheduled_start_at', '<', $now)
                                                ->orWhereNotIn('status', $upcomingStatuses);
                                })
                                ->orderByDesc('scheduled_start_at')
                                ->orderByDesc('id')
                                ->paginate($filters->perPage, ['*'], 'page', $filters->page);
                }

                return $pages;
        }

        public function getEnrolledClinics(Patient $patient): Collection
        {
                return $patient->clinics()
                        ->select([
                                'clinics.id',
                                'clinics.name',
                        ])
                        ->get();
        }

        public function getScheduleClinicOptions(User $user): Collection
        {
                return Clinic::query()
                        ->where('active', true)
                        ->when($user->hasRole(Role::STUDENT), function ($query) use ($user) {
                                $student = $user->student;
                                $periodId = $student?->currentPeriod()->value('period_id');

                                $query->whereHas('scheduleSlots', function ($slots) use ($student, $periodId) {
                                        $slots->where('period_id', $periodId)
                                                ->whereHas('enrollments', function ($enrollments) use ($student) {
                                                        $enrollments->where('student_id', $student?->id)
                                                                ->where('status', ScheduleEnrollment::STATUS_ACTIVE);
                                                });
                                });
                        })
                        ->orderBy('name')
                        ->get(['id', 'name']);
        }

        public function getClinicPeriods(Clinic $clinic, User $user): Collection
        {
                return Period::query()
                        ->where('university_id', $clinic->university_id)
                        ->when($user->hasRole(Role::STUDENT), function ($query) use ($user) {
                                $query->where('id', $user->student?->currentPeriod()->value('period_id'));
                        })
                        ->whereHas('scheduleSlots', function ($query) use ($clinic) {
                                $query->where('clinic_id', $clinic->id);
                        })
                        ->orderByDesc('calendar_year')
                        ->orderByDesc('academic_year')
                        ->orderByDesc('semester')
                        ->get();
        }

        public function getClinicStudents(Patient $patient, array $filters)
        {
                return Student::query()
                        ->with('currentPeriod', 'person')
                        ->whereHas('enrollments.slot', function ($query) use ($filters) {
                                $query
                                        ->where('clinic_id', $filters['clinic_id'])
                                        ->where('period_id', $filters['period_id']);
                        })
                        ->whereHas('currentPeriod', function ($query) use ($filters) {
                                $query->where('period_id', $filters['period_id']);
                        })
                        ->get();
        }

        public function nextCode(string $patientType): string
        {
                $prefix = $patientType === 'pediatric' ? 'P' : 'A';

                $lastCode = Patient::withTrashed()
                        ->where('code', 'like', "{$prefix}-%")
                        ->orderByDesc('id')
                        ->value('code');

                if (!$lastCode) {
                        return "{$prefix}-0001";
                }

                $number = (int) str_replace("{$prefix}-", '', $lastCode);

                return sprintf(
                        '%s-%04d',
                        $prefix,
                        $number + 1,
                );
        }
}
