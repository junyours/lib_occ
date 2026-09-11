<?php
require 'vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$f = App\Models\FloorLayout::with('objects')->find(5);
if (!$f) { echo 'no floor 5'; exit; }
file_put_contents('test_out2.json', json_encode($f->objects));
echo 'done';
