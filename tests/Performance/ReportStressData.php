<?php

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\ScheduleEnrollment;
use App\Models\University;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class ReportStressData
{
    public const REPORTS = [
        'appointments' => ['appointments-reports.view', 'appointments', 'export-excel'],
        'students' => ['students-reports.view', 'students', 'export'],
        'patients' => ['patients-reports.view', 'patients', 'export'],
        'clinics' => ['clinics-reports.view', 'clinics', 'export'],
        'students-performance' => ['students-performance-reports.view', 'students', 'export'],
    ];

    private const ACTIVE_CLINICS = 20;

    private const CLINICS = 24;

    private const VISITS = 3;

    /** @return array{user: int, students: int, appointments: int, period: int, clinic: int} */
    public static function seed(int $patients): array
    {
        return DB::transaction(function () use ($patients): array {
            $today = CarbonImmutable::today();
            $createdAt = $today->subYears(3)->toDateTimeString();
            $university = University::create(['name' => 'Universidade Teste de Carga', 'slug' => 'teste-carga']);
            $admin = $university->users()->create(['email' => 'relatorios@carga.test']);
            $admin->forceFill(['email_verified_at' => $today])->save();
            $admin->person()->create(['university_id' => $university->id, 'name' => 'Responsável Teste']);
            $admin->givePermissionTo(array_map(
                fn (array $report) => Permission::findOrCreate($report[0], 'web'),
                self::REPORTS,
            ));

            $universityId = $university->id;
            $students = intdiv($patients, 5);
            $semester = $today->month <= 6 ? 1 : 2;
            $semesterStart = $today->setDate($today->year, $semester === 1 ? 1 : 7, 1);
            $periodStarts = [];

            for ($visit = 0; $visit < self::VISITS; $visit++) {
                $start = $semesterStart->subYears(self::VISITS - $visit - 1);
                $periodStarts[] = $start;
                foreach ([0, 1] as $cohort) {
                    DB::table('periods')->insert([
                        'id' => self::periodId($visit, $cohort),
                        'university_id' => $universityId,
                        'calendar_year' => $start->year,
                        'academic_year' => 2 + $visit + $cohort,
                        'semester' => $semester,
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ]);
                }
            }

            self::insert('clinics', self::CLINICS, $createdAt, fn (int $id) => [
                'id' => $id,
                'university_id' => $universityId,
                'name' => "Clínica Teste {$id}",
                'active' => $id <= self::ACTIVE_CLINICS,
            ]);
            self::insert('users', $students, $createdAt, fn (int $id) => [
                'id' => $admin->id + $id,
                'university_id' => $universityId,
                'email' => "aluno{$id}@carga.test",
                'email_verified_at' => $id % 9 === 0 ? null : $createdAt,
                'deleted_at' => $id % 13 === 0 ? $createdAt : null,
            ]);
            self::insert('people', $students, $createdAt, fn (int $id) => [
                'id' => $admin->person->id + $id,
                'university_id' => $universityId,
                'user_id' => $admin->id + $id,
                'name' => "Estudante Teste {$id}",
            ]);
            self::insert('students', $students, $createdAt, fn (int $id) => [
                'id' => $id,
                'university_id' => $universityId,
                'user_id' => $admin->id + $id,
                'person_id' => $admin->person->id + $id,
                'registration' => "RA-{$id}",
                'deleted_at' => $id % 13 === 0 ? $createdAt : null,
            ]);
            self::insert('user_invites', $students, $createdAt, fn (int $id) => [
                'university_id' => $universityId,
                'user_id' => $admin->id + $id,
                'email' => "aluno{$id}@carga.test",
                'token' => "convite-teste-{$id}",
                'expires_at' => $today->addDay()->toDateTimeString(),
                'used_at' => $id % 9 === 0 ? null : $createdAt,
            ]);

            foreach ($periodStarts as $visit => $start) {
                $next = $periodStarts[$visit + 1] ?? null;
                self::insert('student_periods', $students, $createdAt, fn (int $id) => [
                    'student_id' => $id,
                    'period_id' => self::periodId($visit, ($id - 1) % 2),
                    'started_at' => $start->toDateString(),
                    'ended_at' => $next?->subDay()->toDateString(),
                    'is_current' => $next === null,
                ]);
            }

            self::insert('patients', $patients, $createdAt, fn (int $id) => [
                'id' => $id,
                'university_id' => $universityId,
                'name' => "Paciente Teste {$id}",
                'code' => "CARGA-{$id}",
                'patient_type' => $id % 5 === 0 ? 'pediatric' : 'adult',
                'status' => Patient::statuses()[($id - 1) % count(Patient::statuses())],
            ]);
            self::insert('patient_students', $patients, $createdAt, fn (int $id) => [
                'patient_id' => $id,
                'student_id' => self::studentFor($id, $students),
            ]);

            $appointments = $patients * self::VISITS;
            $visitData = static function (int $id) use ($students, $periodStarts): array {
                $patient = intdiv($id - 1, self::VISITS) + 1;
                $student = self::studentFor($patient, $students);
                $visit = ($id - 1) % self::VISITS;
                $day = $periodStarts[$visit]->addDays(intdiv($patient - 1, $students) * 7 + ($student % 7));
                $status = Appointment::statuses()[($patient + $visit) % count(Appointment::statuses())];

                return [$patient, $student, $visit, $day->setTime(8 + ($student % 8), 0), $status];
            };

            self::insert('schedule_slots', $appointments, $createdAt, function (int $id) use ($universityId, $visitData): array {
                [, $student, $visit, $start] = $visitData($id);

                return [
                    'id' => $id,
                    'university_id' => $universityId,
                    'period_id' => self::periodId($visit, ($student - 1) % 2),
                    'clinic_id' => 1 + ($student - 1) % self::ACTIVE_CLINICS,
                    'date' => $start->toDateString(),
                    'start_time' => $start->toTimeString(),
                    'end_time' => $start->addHour()->toTimeString(),
                    'available_slots' => 4,
                ];
            });
            self::insert('schedule_slots_responsibles', $appointments, $createdAt, fn (int $id) => [
                'schedule_slot_id' => $id,
                'user_id' => $admin->id,
            ]);
            self::insert('schedule_enrollments', $appointments, $createdAt, function (int $id) use ($visitData): array {
                [, $student, , , $status] = $visitData($id);

                return [
                    'id' => $id,
                    'schedule_slot_id' => $id,
                    'student_id' => $student,
                    'status' => match ($status) {
                        Appointment::STATUS_COMPLETED => ScheduleEnrollment::STATUS_ATTENDED,
                        Appointment::STATUS_CANCELED => ScheduleEnrollment::STATUS_CANCELED,
                        Appointment::STATUS_NO_SHOW => ScheduleEnrollment::STATUS_MISSED,
                        default => ScheduleEnrollment::STATUS_ACTIVE,
                    },
                ];
            });
            self::insert('appointments', $appointments, $createdAt, function (int $id) use ($visitData): array {
                [$patient, $student, , $start, $status] = $visitData($id);

                return [
                    'id' => $id,
                    'schedule_enrollment_id' => $id,
                    'patient_id' => $patient,
                    'student_id' => $student,
                    'scheduled_start_at' => $start->toDateTimeString(),
                    'scheduled_end_at' => $start->addHour()->toDateTimeString(),
                    'status' => $status,
                    'started_at' => $status === Appointment::STATUS_COMPLETED ? $start->toDateTimeString() : null,
                    'finished_at' => $status === Appointment::STATUS_COMPLETED ? $start->addHour()->toDateTimeString() : null,
                ];
            });

            return ['user' => $admin->id, 'students' => $students, 'appointments' => $appointments, 'period' => self::periodId(self::VISITS - 1, 0), 'clinic' => 1];
        });
    }

    private static function periodId(int $visit, int $cohort): int
    {
        return 2 * $visit + $cohort + 1;
    }

    private static function studentFor(int $patient, int $students): int
    {
        return 1 + ($patient - 1) % $students;
    }

    private static function insert(string $table, int $count, string $createdAt, Closure $row): void
    {
        for ($first = 1; $first <= $count; $first += 75) {
            $rows = [];
            for ($id = $first; $id <= min($count, $first + 74); $id++) {
                $rows[] = $row($id) + ['created_at' => $createdAt, 'updated_at' => $createdAt];
            }
            DB::table($table)->insert($rows);
        }
    }
}
