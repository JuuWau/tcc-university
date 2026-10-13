<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\University;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        University::firstOrCreate(
            ['slug' => 'universidade-teste'],
            [
                'name' => 'Universidade Teste',
                'cnpj' => '12.345.678/0001-90',
                'email' => 'teste@universidade.com',
                'phone' => '(11) 1234-5678',
                'cellphone' => '(11) 91234-5678',
            ]
        );

        $this->seedRoles();

        $this->call([
            SpecialtySeeder::class,
            PeriodSeeder::class,

            PermissionSeeder::class,

            AdminUserSeeder::class,
            ReceptionistSeeder::class,
            ProfessorSeeder::class,
            StudentSeeder::class,

            ModelHasRolesSeeder::class,
        ]);
    }

    private function seedRoles(): void
    {
        $roles = [
            Role::ADMIN => ['slug' => 'admin', 'name' => 'Admin'],
            Role::STUDENT => ['slug' => 'student', 'name' => 'Student'],
            Role::RECEPTIONIST => ['slug' => 'recepcionist', 'name' => 'Recepção'],
            Role::PROFESSOR => ['slug' => 'professor', 'name' => 'Professor'],
        ];

        foreach ($roles as $id => $attributes) {
            $existing = Role::query()->where('slug', $attributes['slug'])->first();

            if ($existing && $existing->id !== $id) {
                throw new RuntimeException(
                    "O papel '{$attributes['slug']}' existe com id {$existing->id}, mas o código espera id {$id}."
                );
            }

            Role::unguarded(fn() => Role::query()->firstOrCreate(
                ['id' => $id],
                [...$attributes, 'guard_name' => 'web'],
            ));
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SELECT setval(pg_get_serial_sequence('roles', 'id'), (SELECT MAX(id) FROM roles))");
        }
    }
}
