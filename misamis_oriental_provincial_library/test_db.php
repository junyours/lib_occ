<?php
require 'vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$count = \App\Models\FloorObject::count();
echo "Total objects in DB: " . $count . "\n";
if ($count > 0) {
    echo \App\Models\FloorObject::all()->toJson(JSON_PRETTY_PRINT) . "\n";
} else {
    echo "NO OBJECTS IN DB! The creation or save logic is failing.\n";
}

$floor = \App\Models\FloorLayout::first();
echo "First floor ID: " . $floor->id . "\n";
echo "Floor objects via relation: " . $floor->objects->count() . "\n";
