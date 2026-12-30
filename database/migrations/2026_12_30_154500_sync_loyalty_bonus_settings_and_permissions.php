<?php

use App\Models\AppSetting;
use App\Services\LoyaltyBonusSettingsService;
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

        $permissionNames = [
            'Page:View:ManageLoyaltyBonusSettings',
            'Page:Save:ManageLoyaltyBonusSettings',
        ];

        $permissions = collect($permissionNames)->map(function (string $name): Permission {
            return Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        });

        // Initial grant strictly for super_admin; other roles are assigned via Roles & Permissions.
        Role::query()
            ->where('name', config('filament-shield.super_admin.name', 'super_admin'))
            ->get()
            ->each(function (Role $role) use ($permissions): void {
                $role->givePermissionTo($permissions);
            });

        $defaults = [
            LoyaltyBonusSettingsService::SETTING_RELEASE_PERCENTAGE => LoyaltyBonusSettingsService::formatPercentageValue(LoyaltyBonusSettingsService::DEFAULT_RELEASE_PERCENTAGE),
            LoyaltyBonusSettingsService::SETTING_HOLD_PERCENTAGE => LoyaltyBonusSettingsService::formatPercentageValue(LoyaltyBonusSettingsService::DEFAULT_HOLD_PERCENTAGE),
            LoyaltyBonusSettingsService::SETTING_HOLD_MONTHS => (string) LoyaltyBonusSettingsService::DEFAULT_HOLD_MONTHS,
        ];

        foreach ($defaults as $key => $value) {
            if (AppSetting::query()->where('key', $key)->doesntExist()) {
                AppSetting::query()->create([
                    'key' => $key,
                    'value' => $value,
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::query()
            ->whereIn('name', [
                'Page:View:ManageLoyaltyBonusSettings',
                'Page:Save:ManageLoyaltyBonusSettings',
            ])
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
