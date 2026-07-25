<?php
$start = microtime(true);
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
echo "Bootstrap: " . (microtime(true) - $start) . "s\n";

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
echo "Kernel: " . (microtime(true) - $start) . "s\n";

$request = Illuminate\Http\Request::create('/api/auth/google/redirect', 'GET');
$response = $kernel->handle($request);
echo "Handle: " . (microtime(true) - $start) . "s\n";

$response->send();
$kernel->terminate($request, $response);
echo "Total: " . (microtime(true) - $start) . "s\n";
