<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FloorLayout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class FloorLayoutApiController extends Controller
{
    /**
     * GET /borrower/floor-layouts
     * Return floor layouts. Optional category_ids[] filters to floors that have
     * at least one shelf containing any of the given categories.
     */
    public function index(Request $request): JsonResponse
    {
        $categoryIds = $this->normalizeCategoryIds($request->input('category_ids', []));

        $layouts = FloorLayout::query()
            ->with(['shelves:id,floor_layout_id,category_ids'])
            ->orderBy('name')
            ->get(['id', 'name']);

        if ($categoryIds->isNotEmpty()) {
            $layouts = $layouts
                ->filter(function (FloorLayout $layout) use ($categoryIds) {
                    return $layout->shelves->contains(function ($shelf) use ($categoryIds) {
                        $shelfCategoryIds = collect($shelf->category_ids ?? [])
                            ->map(fn ($id) => (int) $id)
                            ->filter();

                        return $shelfCategoryIds->intersect($categoryIds)->isNotEmpty();
                    });
                })
                ->values()
                ->map(fn (FloorLayout $layout) => [
                    'id' => $layout->id,
                    'name' => $layout->name,
                ]);
        } else {
            $layouts = $layouts->map(fn (FloorLayout $layout) => [
                'id' => $layout->id,
                'name' => $layout->name,
            ]);
        }

        return response()->json($layouts);
    }

    /**
     * GET /borrower/floor-layouts/{id}
     * Return a single floor layout with shelves (including category_ids)
     * and their sections/rows — used by the Floor Map tab.
     */
    public function show(FloorLayout $floorLayout): JsonResponse
    {
        $floorLayout->load([
            'objects',
            'shelves.sections.rows',
        ]);

        $floorLayout->shelves->each(function ($shelf) {
            $shelf->category_ids = collect($shelf->category_ids ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->values()
                ->all();
        });

        return response()->json($floorLayout);
    }

    /**
     * @param  mixed  $raw
     */
    private function normalizeCategoryIds($raw): Collection
    {
        return collect(is_array($raw) ? $raw : [$raw])
            ->flatten()
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();
    }
}
