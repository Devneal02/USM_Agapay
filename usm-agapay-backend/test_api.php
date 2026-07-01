<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = \App\Domain\Auth\Models\User::where('email', 'qa.system.admin@usm.test')->first();
if (!$user) {
    die("User not found\n");
}
\Illuminate\Support\Facades\Auth::login($user);

$service = new \App\Domain\Service\Services\ServiceCatalogService();
$results = $service->list($user, ['manage' => true], 500);

echo json_encode($results->toArray(), JSON_PRETTY_PRINT);
