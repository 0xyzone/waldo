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

        $allPermissions = [
            'ViewAny:IdCardFine',
            'View:IdCardFine',
            'Create:IdCardFine',
            'Update:IdCardFine',
            'Delete:IdCardFine',
            'DeleteAny:IdCardFine',
            'Restore:IdCardFine',
            'ForceDelete:IdCardFine',
            'ForceDeleteAny:IdCardFine',
            'RestoreAny:IdCardFine',
            'Replicate:IdCardFine',
            'Reorder:IdCardFine',
            'HrAcknowledge:IdCardFine',
            'FinanceAcknowledge:IdCardFine',
        ];

        foreach ($allPermissions as $name) {
            Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        // Grant permissions cleanly to matching existing roles without hardcoding new roles
        Role::with('permissions')->get()->each(function (Role $role) use ($allPermissions): void {
            $roleName = (string) $role->name;
            $existingNames = $role->permissions->pluck('name');

            if ($roleName === 'super_admin') {
                $role->givePermissionTo($allPermissions);

                return;
            }

            if (in_array($roleName, ['IT', 'IT Staff'], true) || $existingNames->contains('Create:IdCardRequest')) {
                $role->givePermissionTo([
                    'ViewAny:IdCardFine',
                    'View:IdCardFine',
                    'Create:IdCardFine',
                    'Update:IdCardFine',
                ]);
            }

            if (in_array($roleName, ['HR', 'HR Assist'], true) || $existingNames->contains('HrAcknowledge:NametagFine')) {
                $role->givePermissionTo([
                    'ViewAny:IdCardFine',
                    'View:IdCardFine',
                    'HrAcknowledge:IdCardFine',
                ]);
            }

            if ($roleName === 'Finance' || $existingNames->contains('FinanceAcknowledge:NametagFine')) {
                $role->givePermissionTo([
                    'ViewAny:IdCardFine',
                    'View:IdCardFine',
                    'FinanceAcknowledge:IdCardFine',
                ]);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
