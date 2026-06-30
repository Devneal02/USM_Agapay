<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$notif = \App\Domain\Notification\Models\Notification::latest()->first();
echo json_encode($notif->toArray(), JSON_PRETTY_PRINT);
