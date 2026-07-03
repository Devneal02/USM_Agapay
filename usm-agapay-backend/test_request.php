<?php
require_once __DIR__ . '/vendor/autoload.php';

$request = Illuminate\Http\Request::create(
    '/api/test', 'POST', [], [], [],
    ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
    json_encode(['role' => 'client_1'])
);

echo 'all: ' . json_encode($request->all()) . PHP_EOL;
echo 'input role: ' . $request->input('role') . PHP_EOL;
echo 'json: ' . json_encode($request->json()->all()) . PHP_EOL;
echo 'isJson: ' . ($request->isJson() ? 'yes' : 'no') . PHP_EOL;
echo 'method: ' . $request->method() . PHP_EOL;
echo 'content: ' . $request->getContent() . PHP_EOL;
