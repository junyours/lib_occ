<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\FloorLayout;

class FloorLayoutSeeder extends Seeder
{
    public function run()
    {
        $floors = [
            ['name' => 'Ground Floor', 'slug' => 'ground', 'background_image' => null, 'entrance_x' => 50, 'entrance_y' => 400],
            ['name' => 'Second Floor', 'slug' => 'second', 'background_image' => null, 'entrance_x' => 50, 'entrance_y' => 400],
            ['name' => 'Third Floor', 'slug' => 'third', 'background_image' => null, 'entrance_x' => 50, 'entrance_y' => 400],
        ];

        foreach ($floors as $floor) {
            FloorLayout::updateOrCreate(
                ['slug' => $floor['slug']],
                $floor
            );
        }
    }
}