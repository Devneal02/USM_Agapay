<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "TEMPLATES: \n";
$templates = \App\Domain\Evaluation\Models\EvaluationTemplate::all();
foreach ($templates as $t) {
    echo "ID: {$t->id}, Office ID: {$t->office_id}, Active: {$t->active}, Name: {$t->name}\n";
}
echo "\n\nTICKETS:\n";
$tickets = \App\Domain\Ticket\Models\Ticket::whereIn('status', ['waiting_for_evaluation', 'resolved', 'closed'])->get();
foreach ($tickets as $t) {
    echo "ID: {$t->id}, Current Office ID: {$t->current_office_id}, Service ID: {$t->service_id}, Status: {$t->status}\n";
}
