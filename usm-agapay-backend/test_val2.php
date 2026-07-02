<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = \App\Domain\Auth\Models\User::where("email", "qa.system.admin@usm.test")->first();
\Illuminate\Support\Facades\Auth::login($user);

$request = Illuminate\Http\Request::create("/api/services", "GET", ["manage" => "true"]);
$response = $app->handle($request);
echo $response->getStatusCode() . "\n";
echo $response->getContent() . "\n";
