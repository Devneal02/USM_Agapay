<?php

use App\Domain\Auth\Models\PermissionDependency;
use App\Domain\Auth\Models\PermissionGroup;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        // Upgrade existing databases without resetting their permission catalog or roles.
        foreach (['users' => 'User', 'offices' => 'Office'] as $group => $label) {
            $permission = Permission::firstOrCreate(
                ['name' => "$group.view.details", 'guard_name' => 'web'],
                ['display_name' => "View $label Details", 'description' => "Open the $label details summary.",
                    'permission_group_id' => PermissionGroup::where('key', $group)->value('id')],
            );
            $parent = Permission::where('name', "$group.view")->where('guard_name', 'web')->first();
            if ($parent) {
                PermissionDependency::firstOrCreate(
                    ['permission_id' => $permission->id, 'depends_on_id' => $parent->id],
                    ['type' => 'required'],
                );
            }
            $adminRole = Role::where('name', 'system_admin')->where('guard_name', 'web')->first();
            if ($permission->wasRecentlyCreated && $parent && $adminRole?->hasPermissionTo($parent)) {
                $adminRole->givePermissionTo($permission);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Preserve operator permission assignments on rollback.
    }
};
