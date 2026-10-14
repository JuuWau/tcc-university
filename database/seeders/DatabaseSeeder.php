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
        $this->seedUniversity();
        $this->seedRoles();

        $this->call([
            SpecialtySeeder::class,
            PeriodSeeder::class,
            PermissionSeeder::class,
            AdminUserSeeder::class,
        ]);
    }

    private function seedUniversity(): void
    {
        $university = University::unguarded(fn () => University::query()->firstOrCreate(
            ['slug' => 'fap'],
            [
                'name' => 'Faculdade de Apucarana',
                'cnpj' => '73.243.164/0001-13',
                'email' => 'fap@fap.com.br',
                'phone' => '(43) 3033-8900',
                'cellphone' => '(43) 99975-1729',
            ]
        ));

        $university->address()->firstOrCreate([], [
            'cep' => '86811-500',
            'street' => 'Rua Osvaldo de Oliveira',
            'number' => '600',
            'neighborhood' => 'Jardim Flamingos',
            'city' => 'Apucarana',
            'state' => 'PR',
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
