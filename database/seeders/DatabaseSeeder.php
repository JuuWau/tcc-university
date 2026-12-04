<?php

namespace Database\Seeders;

use App\Models\University;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->seedUniversity();

        $this->call([
            RoleSeeder::class,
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
}
