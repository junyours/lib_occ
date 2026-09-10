<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\FloorLayout;
use App\Models\Shelf;
use App\Models\ShelfSection;
use App\Models\ShelfSectionRow;
use App\Models\Category;

class ShelfSeeder extends Seeder
{
    public function run(): void
    {
        $ground = FloorLayout::where('slug', 'ground')->first();
        $second = FloorLayout::where('slug', 'second')->first();

        if (!$ground || !$second) {
            $this->command->warn('Floor layouts not found. Run FloorLayoutSeeder first.');
            return;
        }

        // Get some category IDs for sample data
        $allCatIds = Category::pluck('id')->toArray();
        $cat1 = array_slice($allCatIds, 0, 2);
        $cat2 = array_slice($allCatIds, 2, 2);
        $cat3 = array_slice($allCatIds, 4, 2);

        $shelves = [
            // Ground Floor shelves
            [
                'floor_layout_id' => $ground->id,
                'code'            => 'SHELF-A',
                'name'            => 'Shelf A – Fiction & Non-Fiction',
                'x_position'      => 150,
                'y_position'      => 100,
                'width'           => 120,
                'height'          => 60,
                'rotation'        => 0,
                'max_capacity'    => 60,
                'category_ids'    => $cat1,
                'sections' => [
                    [
                        'section_code' => 'A-1', 'label' => 'Top Shelf',    'color' => '#4CAF50', 'sort_order' => 1, 'max_capacity' => 20,
                        'rows' => [
                            ['row_code' => 'A-1-R1', 'label' => 'Row 1', 'sort_order' => 1, 'max_capacity' => 10],
                            ['row_code' => 'A-1-R2', 'label' => 'Row 2', 'sort_order' => 2, 'max_capacity' => 10],
                        ],
                    ],
                    [
                        'section_code' => 'A-2', 'label' => 'Middle Shelf', 'color' => '#2196F3', 'sort_order' => 2, 'max_capacity' => 20,
                        'rows' => [
                            ['row_code' => 'A-2-R1', 'label' => 'Row 1', 'sort_order' => 1, 'max_capacity' => 10],
                            ['row_code' => 'A-2-R2', 'label' => 'Row 2', 'sort_order' => 2, 'max_capacity' => 10],
                        ],
                    ],
                    [
                        'section_code' => 'A-3', 'label' => 'Bottom Shelf', 'color' => '#FF9800', 'sort_order' => 3, 'max_capacity' => 20,
                        'rows' => [
                            ['row_code' => 'A-3-R1', 'label' => 'Row 1', 'sort_order' => 1, 'max_capacity' => 10],
                            ['row_code' => 'A-3-R2', 'label' => 'Row 2', 'sort_order' => 2, 'max_capacity' => 10],
                        ],
                    ],
                ],
            ],
            [
                'floor_layout_id' => $ground->id,
                'code'            => 'SHELF-B',
                'name'            => 'Shelf B – Science & Technology',
                'x_position'      => 300,
                'y_position'      => 100,
                'width'           => 120,
                'height'          => 60,
                'rotation'        => 0,
                'max_capacity'    => 60,
                'category_ids'    => $cat2,
                'sections' => [
                    [
                        'section_code' => 'B-1', 'label' => 'Top Shelf',    'color' => '#9C27B0', 'sort_order' => 1, 'max_capacity' => 20,
                        'rows' => [
                            ['row_code' => 'B-1-R1', 'label' => 'Row 1', 'sort_order' => 1, 'max_capacity' => 10],
                            ['row_code' => 'B-1-R2', 'label' => 'Row 2', 'sort_order' => 2, 'max_capacity' => 10],
                        ],
                    ],
                    [
                        'section_code' => 'B-2', 'label' => 'Middle Shelf', 'color' => '#E91E63', 'sort_order' => 2, 'max_capacity' => 20,
                        'rows' => [
                            ['row_code' => 'B-2-R1', 'label' => 'Row 1', 'sort_order' => 1, 'max_capacity' => 10],
                            ['row_code' => 'B-2-R2', 'label' => 'Row 2', 'sort_order' => 2, 'max_capacity' => 10],
                        ],
                    ],
                    [
                        'section_code' => 'B-3', 'label' => 'Bottom Shelf', 'color' => '#00BCD4', 'sort_order' => 3, 'max_capacity' => 20,
                        'rows' => [
                            ['row_code' => 'B-3-R1', 'label' => 'Row 1', 'sort_order' => 1, 'max_capacity' => 10],
                            ['row_code' => 'B-3-R2', 'label' => 'Row 2', 'sort_order' => 2, 'max_capacity' => 10],
                        ],
                    ],
                ],
            ],
            // Second Floor shelves
            [
                'floor_layout_id' => $second->id,
                'code'            => 'SHELF-C',
                'name'            => 'Shelf C – History & Biography',
                'x_position'      => 150,
                'y_position'      => 150,
                'width'           => 120,
                'height'          => 60,
                'rotation'        => 0,
                'max_capacity'    => 60,
                'category_ids'    => $cat3,
                'sections' => [
                    [
                        'section_code' => 'C-1', 'label' => 'Top Shelf',    'color' => '#F44336', 'sort_order' => 1, 'max_capacity' => 20,
                        'rows' => [
                            ['row_code' => 'C-1-R1', 'label' => 'Row 1', 'sort_order' => 1, 'max_capacity' => 10],
                            ['row_code' => 'C-1-R2', 'label' => 'Row 2', 'sort_order' => 2, 'max_capacity' => 10],
                        ],
                    ],
                    [
                        'section_code' => 'C-2', 'label' => 'Middle Shelf', 'color' => '#3F51B5', 'sort_order' => 2, 'max_capacity' => 20,
                        'rows' => [
                            ['row_code' => 'C-2-R1', 'label' => 'Row 1', 'sort_order' => 1, 'max_capacity' => 10],
                            ['row_code' => 'C-2-R2', 'label' => 'Row 2', 'sort_order' => 2, 'max_capacity' => 10],
                        ],
                    ],
                    [
                        'section_code' => 'C-3', 'label' => 'Bottom Shelf', 'color' => '#8BC34A', 'sort_order' => 3, 'max_capacity' => 20,
                        'rows' => [
                            ['row_code' => 'C-3-R1', 'label' => 'Row 1', 'sort_order' => 1, 'max_capacity' => 10],
                            ['row_code' => 'C-3-R2', 'label' => 'Row 2', 'sort_order' => 2, 'max_capacity' => 10],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($shelves as $shelfData) {
            $sections = $shelfData['sections'];
            unset($shelfData['sections']);

            $shelf = Shelf::updateOrCreate(
                [
                    'floor_layout_id' => $shelfData['floor_layout_id'],
                    'code'            => $shelfData['code'],
                ],
                $shelfData
            );

            foreach ($sections as $sectionData) {
                $rows = $sectionData['rows'] ?? [];
                unset($sectionData['rows']);

                $section = ShelfSection::updateOrCreate(
                    [
                        'shelf_id'     => $shelf->id,
                        'section_code' => $sectionData['section_code'],
                    ],
                    array_merge($sectionData, ['shelf_id' => $shelf->id])
                );

                foreach ($rows as $rowData) {
                    ShelfSectionRow::updateOrCreate(
                        [
                            'shelf_section_id' => $section->id,
                            'row_code'         => $rowData['row_code'],
                        ],
                        array_merge($rowData, ['shelf_section_id' => $section->id])
                    );
                }
            }

            $this->command->info("Seeded shelf {$shelf->code} with " . count($sections) . " sections (each with rows).");
        }
    }
}
