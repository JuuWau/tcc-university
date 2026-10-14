<?php

namespace Database\Seeders;

use App\Models\Person;
use App\Models\Role;
use App\Models\University;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Cria o usuário admin e seu registro em people (nome).
     */
    public function run(): void
    {
        $university = University::first();
        if (!$university) {
            $this->command->warn('Nenhuma universidade encontrada. Execute o seed da universidade antes.');

            return;
        }

        $user = User::firstOrCreate(
            ['email' => 'juliawauters04@gmail.com'],
            [
                'university_id' => $university->id,
                'password' => Hash::make('W@uters10'),
                'email_verified_at' => now(),
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ]
        );

        Person::firstOrCreate(
            ['user_id' => $user->id],
            [
                'university_id' => $university->id,
                'name' => 'Administrador',
            ]
        );

        $adminRole = Role::where('slug', 'admin')->first();

        if (! $adminRole) {
            $this->command->warn('Papel admin não encontrado. Execute o seed de papéis antes.');

            return;
        }

        $user->syncRoles([$adminRole]);
    }
}
