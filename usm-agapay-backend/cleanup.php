<?php
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;

try {
    DB::beginTransaction();

    // The current expected role slugs
    $validRoleSlugs = ['system_admin', 'office_admin', 'service_staff', 'client'];
    
    // Delete roles that are not in valid slugs
    $deletedRoles = Role::whereNotIn('name', $validRoleSlugs)->delete();
    
    // Valid permissions are the ones that either have a dot (e.g. offices.manage) or start with access_
    $deletedPermissions = Permission::where('name', 'NOT LIKE', '%.%')
                                    ->where('name', 'NOT LIKE', 'access_%')
                                    ->delete();

    DB::commit();
    echo json_encode(['status' => 'success', 'deleted_roles' => $deletedRoles, 'deleted_permissions' => $deletedPermissions]);
} catch (\Exception $e) {
    DB::rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
