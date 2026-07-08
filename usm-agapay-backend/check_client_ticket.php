<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Check what permissions the client sanctum role has
$role = \Spatie\Permission\Models\Role::where('name', 'client')
    ->where('guard_name', 'sanctum')
    ->first();
echo "Client role (sanctum) permissions:\n";
echo json_encode($role?->permissions->pluck('name')->all() ?? [], JSON_PRETTY_PRINT) . "\n\n";

// Check what user 2 (qa.client1) has
$user = \App\Domain\Auth\Models\User::find(2);
echo "User 2: {$user->email}\n";
echo "  role column: {$user->getAttribute('role')}\n";
echo "  role attribute: {$user->role}\n";
echo "  isClient: " . ($user->isClient() ? 'true' : 'false') . "\n";
echo "  sanctum roles: " . $user->roles->pluck('name')->implode(', ') . "\n";
echo "  has tickets.create (sanctum): " . ($user->hasPermissionTo('tickets.create') ? 'true' : 'false') . "\n";

// Check tickets.create exists for sanctum guard
$perm = \Spatie\Permission\Models\Permission::where('name', 'tickets.create')
    ->where('guard_name', 'sanctum')
    ->first();
echo "\ntickets.create (sanctum) exists: " . ($perm ? 'true' : 'false') . "\n";

// Check the route middleware
echo "\nChecking Spatie permission middleware...\n";
try {
    $can = $user->hasPermissionTo('tickets.create');
    echo "  hasPermissionTo('tickets.create'): " . ($can ? 'true' : 'false') . "\n";
} catch (\Exception $e) {
    echo "  hasPermissionTo ERROR: " . $e->getMessage() . "\n";
}
