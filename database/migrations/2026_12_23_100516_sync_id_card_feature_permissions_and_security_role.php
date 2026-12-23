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

        $permissions = [
            'ViewAny:IdCardTemplate',
            'View:IdCardTemplate',
            'Create:IdCardTemplate',
            'Update:IdCardTemplate',
            'Delete:IdCardTemplate',
            'DeleteAny:IdCardTemplate',
            'Restore:IdCardTemplate',
            'ForceDelete:IdCardTemplate',
            'ForceDeleteAny:IdCardTemplate',
            'RestoreAny:IdCardTemplate',
            'Replicate:IdCardTemplate',
            'Reorder:IdCardTemplate',

            'ViewAny:IdCardVerificationLog',
            'View:IdCardVerificationLog',

            'Page:View:GenerateIdCards',
            'Page:Generate:GenerateIdCards',

            'Page:View:VerifyIdCard',
            'Page:Scan:VerifyIdCard',
            'Page:ViewLogs:VerifyIdCard',
            'Page:RegenerateToken:VerifyIdCard',

            'Page:Save:ManageIdCardPrintSettings',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $securityRole = Role::firstOrCreate([
            'name' => 'Security',
            'guard_name' => 'web',
        ]);

        $securityRole->givePermissionTo([
            'Page:View:VerifyIdCard',
            'Page:Scan:VerifyIdCard',
            'Page:ViewLogs:VerifyIdCard',
            'ViewAny:IdCardVerificationLog',
            'View:IdCardVerificationLog',
        ]);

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
