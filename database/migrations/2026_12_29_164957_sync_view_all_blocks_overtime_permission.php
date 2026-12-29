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
            'name' => 'ViewAllBlocks:OvertimeReport',
            'guard_name' => 'web',
        ]);

        // Preserve full all-block visibility for HR, Finance, and Super Admin roles even if assigned to blocks;
        // other roles with assigned OT blocks will automatically only see their assigned block(s).
        Role::query()
            ->whereIn('name', ['super_admin', 'HR', 'Finance'])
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
            ->where('name', 'ViewAllBlocks:OvertimeReport')
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
