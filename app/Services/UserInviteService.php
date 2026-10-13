<?php

namespace App\Services;

use App\Constants\ActivityLogPrefixes;
use App\Constants\ActivityModules;
use App\Mail\UserInviteMail;
use App\Models\Person;
use App\Models\Student;
use App\Models\User;
use App\Models\UserInvite;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class UserInviteService
{
        public function create(User $user): UserInvite
        {
                UserInvite::where('user_id', $user->id)
                        ->whereNull('used_at')
                        ->update(['used_at' => now()]);

                $invite = UserInvite::create([
                        'user_id' => $user->id,
                        'university_id' => $user->university_id,
                        'email' => $user->email,
                        'token' => Str::uuid(),
                        'expires_at' => now()->addDays(1),
                ]);

                Mail::to($user->email)->send(
                        new UserInviteMail($invite)
                );

                return $invite;
        }

        public function updateStudent(string $token, array $data)
        {
                return DB::transaction(function () use ($token, $data) {
                        $invite = UserInvite::where('token', $token)
                                ->whereNull('used_at')
                                ->firstOrFail();

                        $student = Student::where('user_id', $invite->user_id)
                                ->with(['user', 'person.address'])
                                ->firstOrFail();

                        $student->user->fill([
                                'email' => $data['email'],
                                'password' => Hash::make($data['password']),
                        ]);

                        $changes = ActivityLogService::getChanges(
                                $student->user,
                                ActivityLogPrefixes::USER,
                        );

                        $changes['user.password'] = [
                                'old' => null,
                                'new' => '********',
                        ];

                        $student->user->save();

                        $address = $student->person->address()->firstOrNew([
                                'addressable_id' => $student->person->id,
                                'addressable_type' => Person::class,
                        ]);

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
                                        ? ActivityLogService::getChanges($address, ActivityLogPrefixes::ADDRESS)
                                        : ActivityLogService::getCreatedChanges($address, ActivityLogPrefixes::ADDRESS),
                        );

                        $address->save();

                        $student->person->fill([
                                'user_id' => $student->user_id,
                                'cpf' => $data['cpf'],
                                'phone' => $data['phone'],
                                'birth_date' => $data['birth_date'],
                        ]);

                        $changes = array_merge(
                                $changes,
                                ActivityLogService::getChanges(
                                        $student->person,
                                        ActivityLogPrefixes::PERSON,
                                ),
                        );

                        $student->person->save();

                        $invite->update([
                                'used_at' => now(),
                        ]);

                        ActivityLogService::updated(
                                ActivityModules::STUDENTS,
                                "Concluiu o cadastro do aluno '{$student->person->name}'.",
                                $student,
                                $changes,
                                $student->user_id,
                        );

                        return $student->fresh([
                                'user',
                                'person.address',
                        ]);
                });
        }

        public function findValidByToken(string $token): UserInvite
        {
                return UserInvite::where('token', $token)
                        ->whereNull('used_at')
                        ->where('expires_at', '>', now())
                        ->firstOrFail();
        }

        public function updateStaff(string $token, array $data)
        {
                return DB::transaction(function () use ($token, $data) {
                        $invite = UserInvite::where('token', $token)
                                ->whereNull('used_at')
                                ->where('expires_at', '>', now())
                                ->firstOrFail();

                        $user = User::with('person')->findOrFail($invite->user_id);

                        $user->fill([
                                'password' => Hash::make($data['password']),
                                'email_verified_at' => now(),
                        ]);

                        $changes = ActivityLogService::getChanges(
                                $user,
                                ActivityLogPrefixes::USER,
                        );

                        unset($changes['user.email_verified_at']);

                        $changes['user.password'] = [
                                'old' => null,
                                'new' => '********',
                        ];

                        $user->save();

                        $address = $user->person->address()->firstOrNew([
                                'addressable_id' => $user->person->id,
                                'addressable_type' => Person::class,
                        ]);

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
                                        ? ActivityLogService::getChanges($address, ActivityLogPrefixes::ADDRESS)
                                        : ActivityLogService::getCreatedChanges($address, ActivityLogPrefixes::ADDRESS),
                        );

                        $address->save();

                        $user->person->fill([
                                'name' => $data['name'],
                                'cpf' => $data['cpf'],
                                'phone' => $data['phone'],
                                'birth_date' => $data['birth_date'],
                        ]);

                        $changes = array_merge(
                                $changes,
                                ActivityLogService::getChanges(
                                        $user->person,
                                        ActivityLogPrefixes::PERSON,
                                ),
                        );

                        $user->person->save();

                        $invite->update(['used_at' => now()]);

                        ActivityLogService::updated(
                                ActivityModules::USERS,
                                "Concluiu o cadastro do usuário '{$user->person->name}'.",
                                $user,
                                $changes,
                                $user->id,
                        );

                        return $user->fresh(['person.address']);
                });
        }

        public function completeRegistration(UserInvite $invite, string $password): void
        {
                $user = $invite->user()->with('person')->firstOrFail();

                $user->update([
                        'password' => bcrypt($password),
                        'email_verified_at' => now(),
                ]);

                $invite->update([
                        'used_at' => now(),
                ]);

                $name = $user->person?->name ?? $user->email;

                ActivityLogService::updated(
                        ActivityModules::USERS,
                        "Concluiu o cadastro do usuário '{$name}'.",
                        $user,
                        [
                                'user.password' => [
                                        'old' => null,
                                        'new' => '********',
                                ],
                        ],
                        $user->id,
                );
        }
}
