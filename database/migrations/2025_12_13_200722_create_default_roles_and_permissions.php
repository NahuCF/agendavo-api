<?php

use App\Enums\SystemPermission;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    private $permissions = [
        'calendar' => [
            [
                'name' => SystemPermission::MANAGE_CALENDAR_EVENTS,
                'label' => 'Can manage Calendar Events',
                'description' => 'Allows the user to create, update, and delete calendar events.',
            ],
            [
                'name' => SystemPermission::VIEW_CALENDAR_EVENTS,
                'label' => 'Can view Calendar Events',
                'description' => 'Allows the user to view calendar events without editing.',
            ],
        ],
        'team' => [
            [
                'name' => SystemPermission::MANAGE_TEAM_MEMBERS,
                'label' => 'Can manage Team Members',
                'description' => 'Allows the user to invite, remove, and manage team member roles.',
            ],
            [
                'name' => SystemPermission::VIEW_TEAM_MEMBERS,
                'label' => 'Can view Team Members',
                'description' => 'Allows the user to view team members and their roles.',
            ],
        ],
        'settings' => [
            [
                'name' => SystemPermission::MANAGE_ACCOUNT_SETTINGS,
                'label' => 'Can manage Account Settings',
                'description' => 'Grants access to modify account settings and preferences.',
            ],
            [
                'name' => SystemPermission::VIEW_ACCOUNT_SETTINGS,
                'label' => 'Can view Account Settings',
                'description' => 'Grants read-only access to account settings.',
            ],
        ],
        'integrations' => [
            [
                'name' => SystemPermission::MANAGE_INTEGRATIONS,
                'label' => 'Can manage Integrations',
                'description' => 'Allows management of third-party integrations and API keys.',
            ],
            [
                'name' => SystemPermission::VIEW_INTEGRATIONS,
                'label' => 'Can view Integrations',
                'description' => 'Allows viewing of integration status without management.',
            ],
        ],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {

        foreach ($this->permissions as $group => $items) {
            foreach ($items as $item) {
                Permission::create([
                    'name' => $group.'.'.$item['name']->value,
                    'guard_name' => 'api',
                ]);
            }
        }

        $owner = Role::create(['name' => 'Owner', 'guard_name' => 'api']);
        $admin = Role::create(['name' => 'Admin', 'guard_name' => 'api']);
        $member = Role::create(['name' => 'Member', 'guard_name' => 'api']);

        $all = Permission::all();

        $owner->syncPermissions($all);

        $admin->syncPermissions(
            $all->filter(fn ($perm) => !str_starts_with($perm->name, 'settings.'))
        );

        $member->syncPermissions(
            $all->filter(fn ($perm) => in_array($perm->name, [
                'calendar.view_calendar_events',
                'team.view_team_members',
                'integrations.view_integrations',
            ]))
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Role::whereIn('name', ['Owner', 'Admin', 'Member'])->delete();
    }
};
