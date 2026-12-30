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
            'name' => 'DownloadExcel:TipsReport',
            'guard_name' => 'web',
        ]);

        // Initial grant strictly for super_admin; other roles are configured in Roles & Permissions.
        Role::query()
            ->where('name', config('filament-shield.super_admin.name', 'super_admin'))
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
            ->where('name', 'DownloadExcel:TipsReport')
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
