<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $view = Permission::firstOrCreate([
            'name' => 'patients.personal-page.viewEvaluations',
            'guard_name' => 'web',
        ]);

        $manage = Permission::firstOrCreate([
            'name' => 'patients.personal-page.manageEvaluations',
            'guard_name' => 'web',
        ]);

        Role::query()
            ->whereIn('slug', ['admin', 'student'])
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo([$view, $manage]));

        Role::query()
            ->whereIn('slug', ['professor', 'recepcionist'])
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo($view));

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Role::query()
            ->whereIn('slug', ['admin', 'student', 'recepcionist', 'professor'])
            ->get()
            ->each(function (Role $role) {
                $role->revokePermissionTo([
                    'patients.personal-page.viewEvaluations',
                    'patients.personal-page.manageEvaluations',
                ]);
            });

        Permission::query()
            ->whereIn('name', [
                'patients.personal-page.viewEvaluations',
                'patients.personal-page.manageEvaluations',
            ])
            ->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
