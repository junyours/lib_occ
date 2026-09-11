<?php
require 'vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$req = Illuminate\Http\Request::create('/admin/floors/1/objects/positions', 'POST', [
    'objects' => [['id' => 1, 'x_position' => 10, 'y_position' => 20, 'rotation' => 0]]
]);
$req->headers->set('Accept', 'application/json');
$floor = App\Models\FloorLayout::first();
if(!$floor) { echo 'no floor'; exit; }
try {
    $controller = new App\Http\Controllers\Admin\FloorLayoutController();
    $response = $controller->updateObjectPositions($req, $floor);
    echo $response->getContent();
} catch (\Illuminate\Validation\ValidationException $e) {
    echo json_encode($e->errors());
} catch (\Exception $e) {
    echo $e->getMessage();
}
