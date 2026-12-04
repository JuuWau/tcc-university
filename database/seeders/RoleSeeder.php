<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            Role::ADMIN => ['slug' => 'admin', 'name' => 'Admin'],
            Role::STUDENT => ['slug' => 'student', 'name' => 'Student'],
            Role::RECEPTIONIST => ['slug' => 'recepcionist', 'name' => 'Recepção'],
            Role::PROFESSOR => ['slug' => 'professor', 'name' => 'Professor'],
        ];

        $created = false;

        foreach ($roles as $id => $attributes) {
            $slug = $attributes['slug'];
            $existing = Role::query()->where('slug', $slug)->first();

            if ($existing && $existing->id !== $id) {
                throw new RuntimeException("O papel '{$slug}' existe com id {$existing->id}, mas o código espera id {$id}.");
            }

            $role = Role::unguarded(fn () => Role::query()->firstOrCreate(
                ['id' => $id],
                [...$attributes, 'guard_name' => 'web'],
            ));

            if ($role->slug !== $slug || $role->guard_name !== 'web') {
                throw new RuntimeException("O id {$id} deve corresponder ao papel '{$slug}' para o guard web.");
            }

            $created = $created || $role->wasRecentlyCreated;
        }

        if ($created && DB::getDriverName() === 'pgsql') {
            DB::statement("SELECT setval(pg_get_serial_sequence('roles', 'id'), (SELECT MAX(id) FROM roles))");
        }
    }
}
