<?php

namespace Database\Seeders;

use App\Enums\SystemPermission;
use App\Enums\SystemRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = SystemPermission::cases();
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission->value, 'guard_name' => 'api']);
        }

        $ownerRole = Role::firstOrCreate(['name' => SystemRole::OWNER->value, 'guard_name' => 'api']);
        $ownerRole->givePermissionTo(Permission::all());

        $adminRole = Role::firstOrCreate(['name' => SystemRole::ADMIN->value, 'guard_name' => 'api']);
        $adminRole->givePermissionTo([
            SystemPermission::MANAGE_CALENDAR_EVENTS->value,
            SystemPermission::VIEW_CALENDAR_EVENTS->value,
            SystemPermission::MANAGE_TEAM_MEMBERS->value,
            SystemPermission::VIEW_TEAM_MEMBERS->value,
            SystemPermission::VIEW_ACCOUNT_SETTINGS->value,
            SystemPermission::MANAGE_INTEGRATIONS->value,
            SystemPermission::VIEW_INTEGRATIONS->value,
        ]);

        $memberRole = Role::firstOrCreate(['name' => SystemRole::MEMBER->value, 'guard_name' => 'api']);
        $memberRole->givePermissionTo([
            SystemPermission::VIEW_CALENDAR_EVENTS->value,
            SystemPermission::VIEW_TEAM_MEMBERS->value,
            SystemPermission::VIEW_ACCOUNT_SETTINGS->value,
            SystemPermission::VIEW_INTEGRATIONS->value,
        ]);
    }
}