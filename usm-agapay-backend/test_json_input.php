<?php
require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$request = Illuminate\Http\Request::create(
    '/api/auth/demo',
    'POST',
    [],
    [],
    [],
    ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
    '{"role":"client_1"}'
);

$app->instance('request', $request);

echo "Input (all): " . json_encode($request->all()) . PHP_EOL;
echo "Input (role): " . $request->input('role') . PHP_EOL;
echo "JSON: " . json_encode($request->json()->all()) . PHP_EOL;
echo "Content: " . $request->getContent() . PHP_EOL;
