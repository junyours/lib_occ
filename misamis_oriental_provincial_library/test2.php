<?php
require 'vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$floor = App\Models\FloorLayout::first();
if(!$floor) { echo "No floor found\n"; exit; }

$controller = new App\Http\Controllers\Admin\FloorLayoutController();
$req = Illuminate\Http\Request::create('/admin/floors/'.$floor->id.'/objects/positions', 'POST', [
    'objects' => [['id' => 1, 'x_position' => 10, 'y_position' => 20, 'rotation' => 0]]
]);
$req->headers->set('Accept', 'application/json');

try {
    $res = $controller->updateObjectPositions($req, $floor);
    echo $res->getContent();
} catch (\Illuminate\Validation\ValidationException $e) {
    echo "VALIDATION ERROR: " . json_encode($e->errors()) . "\n";
} catch (\Exception $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n";
}
