<?php
require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';

$request = Illuminate\Http\Request::capture();
echo "isJson: " . ($request->isJson() ? 'true' : 'false') . PHP_EOL;
echo "input role: " . ($request->input('role') ?? 'NULL') . PHP_EOL;
echo "all: " . json_encode($request->all()) . PHP_EOL;
echo "content: " . $request->getContent() . PHP_EOL;
echo "header content-type: " . $request->header('Content-Type') . PHP_EOL;
echo "server content-type: " . ($_SERVER['CONTENT_TYPE'] ?? 'not set') . PHP_EOL;
