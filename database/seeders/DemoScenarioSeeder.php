<?php

namespace Database\Seeders;

use App\Constants\ActivityActions;
use App\Constants\ActivityModules;
use App\Constants\StudentPeriodExitReasons;
use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\ClinicalEvaluation;
use App\Models\Patient;
use App\Models\Period;
use App\Models\Person;
use App\Models\PrePatient;
use App\Models\Procedure;
use App\Models\Role;
use App\Models\ScheduleEnrollment;
use App\Models\ScheduleSlot;
use App\Models\Specialty;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DemoScenarioSeeder extends Seeder
{
    public const UNIVERSITY_SLUG = 'acadent-demonstracao';

    public const PASSWORD = 'AcadentDemo!123';

    public function run(PermissionSeeder $permissions): void
    {
        // if (! app()->environment('local', 'testing')) {
        //     throw new RuntimeException('O cenário de demonstração só pode ser criado em ambiente local ou de testes.');
        // }

        $today = CarbonImmutable::today();
        $currentSemester = $this->semesterStart($today);

        $created = DB::transaction(function () use ($permissions, $today, $currentSemester): bool {
            $university = University::query()->createOrFirst(
                ['slug' => self::UNIVERSITY_SLUG],
                ['name' => 'Acadent — Universidade de Demonstração'],
            );

            $created = $university->wasRecentlyCreated;
            $password = Hash::make(self::PASSWORD);

            if ($created) {
                $this->call(RoleSeeder::class);
                $this->seedInitialScenario($university, $permissions, $currentSemester, $today, $password);
            } else {
                $university = University::query()->lockForUpdate()->findOrFail($university->id);
            }

            $this->seedAdditionalProfiles($university, $permissions, $today, $password);
            $this->fillDemoPeopleDetails($university, $today);
            $this->fillDemoPatientDetails($university);
            $this->seedEvaluations($university, $today);

            return $created;
        });

        $this->command?->info($created
            ? 'Cenário criado na universidade Acadent — Universidade de Demonstração.'
            : 'Cenário de demonstração atualizado. Os dados já preenchidos foram preservados.');
        $this->command?->line('Admin: admin@demo.acadent.test (criado com e-mail verificado no cenário inicial)');
        $this->command?->line('Recepção: recepcao@demo.acadent.test, recepcao02@demo.acadent.test e recepcao03@demo.acadent.test');
        $this->command?->line('Professores: professor@demo.acadent.test, professor02@demo.acadent.test e professor03@demo.acadent.test');
        $this->command?->line('Estudantes: aluno01@demo.acadent.test a aluno12@demo.acadent.test');
        $this->command?->line('Senha inicial: '.self::PASSWORD);
    }

    private function seedInitialScenario(University $university, PermissionSeeder $permissions, CarbonImmutable $currentSemester, CarbonImmutable $today, string $password): void
    {
        $admin = $this->user($university, 'admin', 'Marina Nogueira', Role::ADMIN, $password, $today);
        $receptionist = $this->user($university, 'recepcao', 'Rafael Monteiro', Role::RECEPTIONIST, $password, $today);
        $professor = $this->user($university, 'professor', 'Helena Carvalho', Role::PROFESSOR, $password, $today);
        $students = $this->seedStudents($university, $currentSemester, $today, $password);

        $permissions->seedForUsers([
            'admin' => [$admin],
            'recepcionist' => [$receptionist],
            'professor' => [$professor],
            'student' => array_map(fn (Student $student) => $student->user, $students),
        ]);

        [$integrated, $screening, $restoration, $evaluation] = $this->seedClinics($university);
        $patients = $this->seedPatients($university, $integrated, $students, $today);

        $this->seedSchedules(
            $integrated, $restoration, $professor,
            array_slice($students, 0, 6), array_slice($patients, 0, 6),
            4, $currentSemester, $today,
        );
        $this->seedSchedules(
            $screening, $evaluation, $professor,
            array_slice($students, 6, 6), array_slice($patients, 6, 6),
            3, $currentSemester, $today,
        );

        $this->seedProgressionLog($students[0], $admin, $currentSemester);
    }

    private function seedAdditionalProfiles(University $university, PermissionSeeder $permissions, CarbonImmutable $today, string $password): void
    {
        $professors = [
            $this->user($university, 'professor02', 'Marcelo Andrade', Role::PROFESSOR, $password, $today),
            $this->user($university, 'professor03', 'Sofia Martins', Role::PROFESSOR, $password, $today),
        ];
        $receptionists = [
            $this->user($university, 'recepcao02', 'Camila Santos', Role::RECEPTIONIST, $password, $today),
            $this->user($university, 'recepcao03', 'Lucas Ferreira', Role::RECEPTIONIST, $password, $today),
        ];

        $newProfessors = array_filter($professors, fn (User $user) => $user->wasRecentlyCreated);
        $newReceptionists = array_filter($receptionists, fn (User $user) => $user->wasRecentlyCreated);
        if ($newProfessors || $newReceptionists) {
            $permissions->seedForUsers([
                'professor' => array_values($newProfessors),
                'recepcionist' => array_values($newReceptionists),
            ]);
        }

        $this->seedAdditionalPatient($university, '0019', 'Yasmin Oliveira', 'female', '900005', $professors[0], $today->addDays(4)->setTime(9, 0));
        $this->seedAdditionalPatient($university, '0020', 'André Neves', 'male', '900011', $professors[1], $today->addDays(5)->setTime(14, 0));
    }

    private function seedAdditionalPatient(
        University $university,
        string $number,
        string $name,
        string $biologicalSex,
        string $studentRegistration,
        User $professor,
        CarbonImmutable $start,
    ): void {
        $email = "paciente{$number}@demo.acadent.test";
        $patients = $university->patients()->withTrashed();

        if ((clone $patients)->where('email', $email)->exists()) {
            return;
        }

        $patient = $patients->firstOrCreate(['code' => "A-{$number}"], [
            'name' => $name,
            'email' => $email,
            'birth_date' => $start->subYears(32)->toDateString(),
            'biological_sex' => $biologicalSex,
            'patient_type' => 'adult',
            'status' => Patient::STATUS_ATIVO,
        ]);

        if (! $patient->wasRecentlyCreated) {
            return;
        }

        $students = $university->students()->whereHas('currentPeriod')->orderBy('id');
        $student = (clone $students)->where('registration', $studentRegistration)->first() ?? $students->firstOrFail();
        $patient->students()->attach($student);

        if ($professor->trashed()) {
            return;
        }

        $clinic = Clinic::query()->firstOrCreate([
            'university_id' => $university->id,
            'name' => 'Clínica de Acompanhamento',
        ]);
        $slot = $this->createSlot($clinic, $student->currentPeriod->period, $professor, $start, 4, allowProcedureBooking: false);

        $hasEnrollment = $student->enrollments()
            ->where('status', '!=', ScheduleEnrollment::STATUS_CANCELED)
            ->whereHas('slot', fn ($query) => $query->whereDate('date', $start->toDateString()))
            ->exists();

        if (! $hasEnrollment) {
            $this->seedAppointment($slot, $student, $patient, $start, Appointment::STATUS_SCHEDULED);
        }
    }

    private function user(University $university, string $login, string $name, int $role, string $password, ?CarbonImmutable $verifiedAt): User
    {
        $user = $university->users()->withTrashed()->firstOrNew(
            ['email' => "{$login}@demo.acadent.test"],
            ['password' => $password],
        );

        if ($user->exists) {
            return $user;
        }

        $user->email_verified_at = $verifiedAt;
        $user->save();
        $user->assignRole($role);
        $user->person()->create(['university_id' => $university->id, 'name' => $name]);

        return $user;
    }

    private function fillDemoPeopleDetails(University $university, CarbonImmutable $today): void
    {
        $logins = [
            'admin', 'professor', 'professor02', 'professor03', 'recepcao', 'recepcao02', 'recepcao03',
            ...array_map(fn (int $number) => sprintf('aluno%02d', $number), range(1, 16)),
        ];
        $emails = array_map(fn (string $login) => "{$login}@demo.acadent.test", $logins);
        $people = $university->people()->withTrashed()
            ->whereHas('user', fn ($query) => $query->withTrashed()
                ->whereIn('email', $emails)
                ->whereNotNull('email_verified_at'))
            ->with('address')
            ->orderBy('id')
            ->get();
        $existingCpfs = DB::table('people');

        foreach ($people as $person) {
            $this->fillDemoContacts($person, $existingCpfs, cpfPrefix: 1);

            if (blank($person->birth_date)) {
                $person->birth_date = $today->subYears(24 + $person->id % 15)->toDateString();
            }

            if ($person->isDirty()) {
                $person->save();
            }

            $address = $person->address ?? $person->address()->make();
            $defaults = [
                'cep' => '01001-000',
                'street' => 'Praça da Sé',
                'number' => (string) (100 + $person->id % 900),
                'neighborhood' => 'Sé',
                'city' => 'São Paulo',
                'state' => 'SP',
            ];

            foreach ($defaults as $field => $value) {
                if (blank($address->getAttribute($field))) {
                    $address->setAttribute($field, $value);
                }
            }

            if ($address->isDirty()) {
                $address->save();
            }
        }
    }

    private function fillDemoPatientDetails(University $university): void
    {
        $emails = array_map(fn (int $number) => sprintf('paciente%04d@demo.acadent.test', $number), range(1, 20));
        $patients = $university->patients()
            ->whereIn('email', $emails)
            ->orderBy('id')
            ->get();
        $existingCpfs = DB::table('patients')->where('university_id', $university->id);

        foreach ($patients as $patient) {
            $this->fillDemoContacts($patient, $existingCpfs, cpfPrefix: 2);

            if ($patient->patient_type === 'pediatric') {
                $patient->patient_type = 'pediatrics';
            }

            if ($patient->isDirty()) {
                $patient->save();
            }
        }
    }

    private function fillDemoContacts(Person|Patient $profile, Builder $existingCpfs, int $cpfPrefix): void
    {
        if (blank($profile->cpf)) {
            $profile->cpf = $this->availableDemoCpf($existingCpfs, $cpfPrefix, $profile->id);
        }

        if (blank($profile->phone)) {
            $profile->phone = sprintf('(11) 00000-%04d', $profile->id % 10_000);
        }
    }

    private function availableDemoCpf(Builder $existingCpfs, int $prefix, int $sequence): string
    {
        do {
            $digits = sprintf('%03d%06d', $prefix, $sequence++ % 1_000_000);

            for ($length = 9; $length <= 10; $length++) {
                $sum = 0;

                for ($index = 0; $index < $length; $index++) {
                    $sum += (int) $digits[$index] * ($length + 1 - $index);
                }

                $digits .= (10 * $sum % 11) % 10;
            }

            $cpf = sprintf('%s.%s.%s-%s', substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6, 3), substr($digits, 9));
        } while ((clone $existingCpfs)->whereIn('cpf', [$digits, $cpf])->exists());

        return $cpf;
    }

    /** @return list<Student> */
    private function seedStudents(University $university, CarbonImmutable $currentSemester, CarbonImmutable $today, string $password): array
    {
        $names = [
            'Ana Ribeiro', 'Bruno Lopes', 'Carolina Prado', 'Daniel Rocha', 'Elisa Freitas', 'Felipe Moraes',
            'Gabriela Reis', 'Henrique Dias', 'Isabela Leal', 'João Campos', 'Larissa Pinto', 'Miguel Duarte',
            'Natália Mendes', 'Otávio Ramos', 'Paula Farias', 'Renato Torres',
        ];

        $students = [];
        $semesterStarts = [$currentSemester->subYear(), $currentSemester->subMonths(6), $currentSemester];

        foreach ($names as $index => $name) {
            $number = sprintf('%02d', $index + 1);
            $academicYear = $index < 6 ? 4 : 3;
            $invitePending = in_array($number, ['13', '14'], true);
            $inactive = in_array($number, ['15', '16'], true);
            $user = $this->user(
                $university, "aluno{$number}", $name, Role::STUDENT,
                $invitePending ? Str::random(40) : $password,
                $invitePending ? null : $today->subMonths(2),
            );
            $student = $university->students()->create([
                'user_id' => $user->id,
                'person_id' => $user->person->id,
                'registration' => "9000{$number}",
            ]);
            $student->setRelation('user', $user);

            $user->invite()->create([
                'university_id' => $university->id,
                'email' => $user->email,
                'token' => (string) Str::uuid(),
                'expires_at' => $number === '13' ? $today->addDays(7) : $today->subDay(),
                'used_at' => $user->email_verified_at,
            ]);

            foreach ($semesterStarts as $position => $start) {
                $next = $semesterStarts[$position + 1] ?? null;
                $period = $this->period($university->id, $start, $academicYear - ($currentSemester->year - $start->year));
                $student->periods()->attach($period, [
                    'started_at' => $start->toDateString(),
                    'ended_at' => $next?->subDay()->toDateString(),
                    'exit_reason' => $next ? StudentPeriodExitReasons::PROGRESSION : null,
                    'is_current' => $next === null,
                ]);
            }

            if ($inactive) {
                $student->delete();
                $user->delete();
                $user->person->delete();
            }

            $students[] = $student;
        }

        foreach ([3, 4] as $academicYear) {
            $this->period($university->id, $currentSemester->addMonths(6), $academicYear + (int) ($currentSemester->month === 7));
        }

        return $students;
    }

    private function period(int $universityId, CarbonImmutable $date, int $academicYear): Period
    {
        return Period::query()->firstOrCreate([
            'university_id' => $universityId,
            'calendar_year' => $date->year,
            'semester' => $date->month <= 6 ? 1 : 2,
            'academic_year' => $academicYear,
        ]);
    }

    private function semesterStart(CarbonImmutable $date): CarbonImmutable
    {
        return $date->setDate($date->year, $date->month <= 6 ? 1 : 7, 1);
    }

    /** @return array{Clinic, Clinic, Procedure, Procedure} */
    private function seedClinics(University $university): array
    {
        $integrated = Clinic::create(['university_id' => $university->id, 'name' => 'Clínica Integrada']);
        $screening = Clinic::create(['university_id' => $university->id, 'name' => 'Clínica de Triagem']);
        Clinic::create(['university_id' => $university->id, 'name' => 'Clínica de Prevenção']);
        Clinic::create(['university_id' => $university->id, 'name' => 'Clínica de Prótese', 'active' => false]);

        $dentistry = Specialty::create(['university_id' => $university->id, 'name' => 'Dentística']);
        $diagnosis = Specialty::create(['university_id' => $university->id, 'name' => 'Diagnóstico Bucal']);
        $integrated->specialties()->attach($dentistry);
        $screening->specialties()->attach($diagnosis);

        $restoration = $dentistry->procedures()->create(['university_id' => $university->id, 'name' => 'Restauração em resina']);
        $evaluation = $diagnosis->procedures()->create(['university_id' => $university->id, 'name' => 'Avaliação odontológica']);

        return [$integrated, $screening, $restoration, $evaluation];
    }

    /**
     * @param  list<Student>  $students
     * @return list<Patient>
     */
    private function seedPatients(University $university, Clinic $clinic, array $students, CarbonImmutable $today): array
    {
        $names = [
            'Beatriz Almeida', 'Caio Barbosa', 'Diana Fernandes', 'Eduardo Cardoso', 'Flávia Vieira', 'Gustavo Lima',
            'Heloísa Marques', 'Igor Souza', 'Júlia Moreira', 'Lucas Azevedo', 'Manuela Teixeira', 'Nicolas Correia',
            'Olívia Castro', 'Pedro Martins', 'Raquel Pires', 'Samuel Santos', 'Teresa Batista', 'Vinícius Lobato',
        ];
        $converted = $this->prePatient($university, $names[0], PrePatient::STATUS_CONVERTED, $today);
        $converted->prePatientClinics()->create(['clinic_id' => $clinic->id, 'enrolled_at' => $today->subDays(10)]);
        $waiting = $this->prePatient($university, 'Adriana Tavares', PrePatient::STATUS_WAITING, $today);
        $waiting->waitingLists()->create(['clinic_id' => $clinic->id, 'enrolled_at' => $today->subDays(3)]);
        $this->prePatient($university, 'Diego Amorim', PrePatient::STATUS_WAITING, $today, 'male');
        $this->prePatient($university, 'Letícia Cruz', PrePatient::STATUS_CANCELED, $today);

        $patients = [];
        $otherStatuses = [
            Patient::STATUS_CONCLUIDO, Patient::STATUS_INATIVO, Patient::STATUS_PAUSA_TRATAMENTO,
            Patient::STATUS_ABANDONO, Patient::STATUS_TRANSFERENCIA, Patient::STATUS_ATIVO,
        ];

        foreach ($names as $index => $name) {
            $pediatric = $index >= 16;
            $number = sprintf('%04d', $index + 1);
            $patient = $university->patients()->create([
                'pre_patient_id' => $index === 0 ? $converted->id : null,
                'name' => $name,
                'code' => ($pediatric ? 'P-' : 'A-').$number,
                'email' => "paciente{$number}@demo.acadent.test",
                'birth_date' => $today->subYears($pediatric ? 9 : 35)->toDateString(),
                'biological_sex' => $index % 2 === 0 ? 'female' : 'male',
                'patient_type' => $pediatric ? 'pediatrics' : 'adult',
                'status' => $otherStatuses[$index - 12] ?? ($index % 2 === 0 ? Patient::STATUS_TRATAMENTO : Patient::STATUS_ATIVO),
            ]);
            $patient->students()->attach($students[$index % 12]);
            $patients[] = $patient;
        }

        $patients[0]->students()->attach($students[1]);

        return $patients;
    }

    private function prePatient(University $university, string $name, string $status, CarbonImmutable $today, string $biologicalSex = 'female'): PrePatient
    {
        return PrePatient::create([
            'university_id' => $university->id,
            'name' => $name,
            'birth_date' => $today->subYears(35)->toDateString(),
            'biological_sex' => $biologicalSex,
            'patient_type' => 'adult',
            'status' => $status,
        ]);
    }

    /**
     * @param  list<Student>  $students
     * @param  list<Patient>  $patients
     */
    private function seedSchedules(
        Clinic $clinic,
        Procedure $procedure,
        User $professor,
        array $students,
        array $patients,
        int $academicYear,
        CarbonImmutable $currentSemester,
        CarbonImmutable $today,
    ): void {
        $sessions = [
            [$currentSemester->subYear()->addDays(12), 4, [Appointment::STATUS_COMPLETED, Appointment::STATUS_COMPLETED, Appointment::STATUS_NO_SHOW, Appointment::STATUS_CANCELED]],
            [$today->subDays(2), 4, [Appointment::STATUS_COMPLETED, Appointment::STATUS_COMPLETED, Appointment::STATUS_NO_SHOW, Appointment::STATUS_RESCHEDULED]],
            [$today, 5, [Appointment::STATUS_WAITING, Appointment::STATUS_CONFIRMED, Appointment::STATUS_SCHEDULED]],
            [$today->addDay(), 3, [Appointment::STATUS_SCHEDULED, Appointment::STATUS_CONFIRMED, Appointment::STATUS_SCHEDULED]],
            [$today->addDays(3), 4, []],
        ];

        $hour = $academicYear === 4 ? 8 : 13;

        foreach ($sessions as [$date, $capacity, $statuses]) {
            $semester = $date->lt($currentSemester) ? $this->semesterStart($date) : $currentSemester;
            $period = $this->period($clinic->university_id, $semester, $academicYear - ($currentSemester->year - $semester->year));
            $start = $date->setHour($hour);
            $slot = $this->createSlot($clinic, $period, $professor, $start, $capacity);

            foreach ($statuses as $index => $status) {
                $this->seedAppointment($slot, $students[$index], $patients[$index], $start, $status, $procedure);
            }
        }
    }

    private function createSlot(Clinic $clinic, Period $period, User $professor, CarbonImmutable $start, int $capacity, bool $allowProcedureBooking = true): ScheduleSlot
    {
        $slot = $clinic->scheduleSlots()->create([
            'university_id' => $clinic->university_id,
            'period_id' => $period->id,
            'date' => $start->toDateString(),
            'start_time' => $start->toTimeString(),
            'end_time' => $start->addHours(3)->toTimeString(),
            'available_slots' => $capacity,
            'allow_student_booking' => true,
            'allow_procedure_booking' => $allowProcedureBooking,
        ]);
        $slot->responsibles()->attach($professor);

        return $slot;
    }

    private function seedAppointment(ScheduleSlot $slot, Student $student, Patient $patient, CarbonImmutable $start, string $status, ?Procedure $procedure = null): void
    {
        $enrollment = $slot->enrollments()->create([
            'student_id' => $student->id,
            'status' => match ($status) {
                Appointment::STATUS_COMPLETED, Appointment::STATUS_RESCHEDULED => ScheduleEnrollment::STATUS_ATTENDED,
                Appointment::STATUS_NO_SHOW => ScheduleEnrollment::STATUS_MISSED,
                Appointment::STATUS_CANCELED => ScheduleEnrollment::STATUS_CANCELED,
                default => ScheduleEnrollment::STATUS_ACTIVE,
            },
        ]);

        $completed = $status === Appointment::STATUS_COMPLETED;
        $enrollment->appointments()->create([
            'patient_id' => $patient->id,
            'student_id' => $student->id,
            'procedure_id' => $procedure?->id,
            'scheduled_start_at' => $start,
            'scheduled_end_at' => $start->addHour(),
            'status' => $status,
            'started_at' => $completed ? $start->addMinutes(5) : null,
            'finished_at' => $completed ? $start->addMinutes(45) : null,
            'notes' => $completed ? 'Atendimento concluído no cenário de demonstração.' : null,
        ]);
    }

    private function seedEvaluations(University $university, CarbonImmutable $today): void
    {
        $patients = $university->patients()
            ->where('email', 'like', 'paciente%@demo.acadent.test')
            ->whereDoesntHave('evaluations', fn ($query) => $query->withTrashed())
            ->with(['students' => fn ($query) => $query->orderBy('students.id')])
            ->orderBy('patients.id')
            ->get();

        if ($patients->isEmpty()) {
            return;
        }

        $procedure = Procedure::query()
            ->where('university_id', $university->id)
            ->where('name', 'Avaliação odontológica')
            ->first();
        $adminId = $university->users()->role(Role::ADMIN)->value('users.id');

        $complaints = [
            'Sensibilidade ao frio relatada durante a triagem.',
            'Consulta odontológica de rotina.',
            'Desconforto relatado durante a mastigação.',
            'Retorno para acompanhamento odontológico.',
        ];

        foreach ($patients as $index => $patient) {
            $authorId = $patient->students->first()?->user_id ?? $adminId;
            if ($authorId === null) {
                continue;
            }

            $completed = $index % 2 === 1;
            $evaluatedAt = $today->subDays(1 + intdiv($index, 2))->setTime(10, 0);
            $evaluation = $patient->evaluations()->create([
                'university_id' => $university->id,
                'user_id' => $authorId,
                'status' => $completed ? ClinicalEvaluation::STATUS_COMPLETED : ClinicalEvaluation::STATUS_DRAFT,
                'complaint' => $complaints[$index % count($complaints)],
                'history' => 'Registro fictício para teste de avaliação clínica.',
                'evaluated_at' => $evaluatedAt,
                'completed_at' => $completed ? $evaluatedAt->addMinutes(20) : null,
            ]);

            if ($procedure) {
                $evaluation->items()->create([
                    'procedure_id' => $procedure->id,
                    'tooth' => $patient->patient_type === 'adult' && $index % 2 === 0 ? '16' : null,
                ]);
            }
        }
    }

    private function seedProgressionLog(Student $student, User $admin, CarbonImmutable $currentSemester): void
    {
        $periods = $student->periods()->orderByPivot('started_at')->get();
        $previous = $periods->last(fn (Period $period) => $period->calendar_year < $currentSemester->year);
        $next = $periods->firstWhere('calendar_year', $currentSemester->year);

        $log = new ActivityLog([
            'user_id' => $admin->id,
            'module' => ActivityModules::STUDENTS,
            'action' => ActivityActions::UPDATE,
            'description' => 'Registrou a progressão acadêmica de Ana Ribeiro.',
            'model_type' => $student->getMorphClass(),
            'model_id' => $student->id,
            'changes' => [
                'period_id' => ['old' => $previous->id, 'new' => $next->id],
                'period_change_reason' => ['old' => null, 'new' => StudentPeriodExitReasons::LABELS[StudentPeriodExitReasons::PROGRESSION]],
            ],
        ]);
        $log->created_at = $next->pivot->started_at;
        $log->save();
    }
}
