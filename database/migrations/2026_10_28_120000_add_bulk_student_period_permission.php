<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSION = 'students.bulkChangePeriod';

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permission = Permission::firstOrCreate([
            'name' => self::PERMISSION,
            'guard_name' => 'web',
        ]);

        Role::query()
            ->where('slug', 'admin')
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo($permission));

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Role::query()
            ->where('slug', 'admin')
            ->get()
            ->each(fn (Role $role) => $role->revokePermissionTo(self::PERMISSION));

        Permission::query()->where('name', self::PERMISSION)->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
