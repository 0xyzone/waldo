<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::firstOrCreate([
            'name' => 'ViewConvertedEmployee:BiometricAllotment',
            'guard_name' => 'web',
        ]);

        Role::query()
            ->whereIn('name', ['super_admin', 'HR'])
            ->get()
            ->each(function (Role $role) use ($permission): void {
                $role->givePermissionTo($permission);
            });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::query()
            ->where('name', 'ViewConvertedEmployee:BiometricAllotment')
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
