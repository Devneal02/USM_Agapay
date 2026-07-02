<?php
require_once __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';

$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['CONTENT_TYPE'] = 'application/json';
$_SERVER['REQUEST_URI'] = '/api/auth/demo';
$_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['SERVER_PORT'] = '8000';
$_SERVER['HTTP_HOST'] = 'localhost:8000';
$_SERVER['HTTP_ACCEPT'] = 'application/json';
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/public/index.php';

$request = Illuminate\Http\Request::capture();
$request->initialize([], [], [], [], [], $_SERVER, '{"role":"client_1"}');
$request->setJson(new Symfony\Component\HttpFoundation\ParameterBag(['role' => 'client_1']));

echo "isJson: " . ($request->isJson() ? 'true' : 'false') . "\n";
echo "input role: " . $request->input('role') . "\n";
echo "all: " . json_encode($request->all()) . "\n";
echo "content: " . $request->getContent() . "\n";
