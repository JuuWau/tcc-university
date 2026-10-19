<?php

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

        Role::query()
            ->where('slug', 'recepcionist')
            ->first()
            ?->revokePermissionTo('patients.personal-page.manageEvaluations');

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $role = Role::query()->where('slug', 'recepcionist')->first();

        if ($role && ! $role->hasPermissionTo('patients.personal-page.manageEvaluations')) {
            $role->givePermissionTo('patients.personal-page.manageEvaluations');
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
