<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FloorLayout;
use App\Models\FloorObject;
use App\Models\Shelf;
use App\Models\ShelfSection;
use App\Models\ShelfSectionRow;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FloorLayoutController extends Controller
{
    public function index()
    {
        $floors = FloorLayout::with(['shelves.sections', 'objects'])->get();
        return view('admin.floors.index', compact('floors'));
    }

    public function create()
    {
        return view('admin.floors.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'             => 'required|string|max:255',
            'slug'             => 'required|string|max:255|unique:floor_layouts',
            'entrance_x'       => 'nullable|integer',
            'entrance_y'       => 'nullable|integer',
            'background_image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $data = $request->except('background_image');
        $data['entrance_x'] = $request->input('entrance_x', 50);
        $data['entrance_y'] = $request->input('entrance_y', 400);

        if ($request->hasFile('background_image')) {
            $data['background_image'] = $request->file('background_image')->store('floor_images', 'public');
        }

        FloorLayout::create($data);

        return redirect()->route('admin.floors.index')->with('success', 'Floor layout added successfully.');
    }

    public function edit(FloorLayout $floor)
    {
        return view('admin.floors.edit', compact('floor'));
    }

    public function update(Request $request, FloorLayout $floor)
    {
        $request->validate([
            'name'             => 'required|string|max:255',
            'entrance_x'       => 'required|integer|min:0|max:1000',
            'entrance_y'       => 'required|integer|min:0|max:650',
            'background_image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $floor->name       = $request->name;
        $floor->entrance_x = $request->entrance_x;
        $floor->entrance_y = $request->entrance_y;

        if ($request->hasFile('background_image')) {
            // Replace existing image
            if ($floor->background_image) {
                Storage::disk('public')->delete($floor->background_image);
            }
            $floor->background_image = $request->file('background_image')->store('floor_images', 'public');
        } elseif ($request->input('remove_background') === '1') {
            // Explicitly removed via the Remove button
            if ($floor->background_image) {
                Storage::disk('public')->delete($floor->background_image);
            }
            $floor->background_image = null;
        }

        $floor->save();

        return redirect()->route('admin.floors.edit', $floor)
            ->with('success', 'Floor layout updated successfully.');
    }

    public function destroy(FloorLayout $floor)
    {
        if ($floor->background_image) {
            Storage::disk('public')->delete($floor->background_image);
        }
        $floor->delete();

        return redirect()->route('admin.floors.index')->with('success', 'Floor layout deleted.');
    }

    // ─── Floor Editor ── ─────────────────────────────────────────────────────

    public function editor(FloorLayout $floor)
    {
        $floor->load([
            'shelves.sections.rows.books' => function ($query) {
                $query->select('id', 'title', 'call_number', 'shelf_section_row_id');
            },
            'objects',
        ]);
        $categories = \App\Models\Category::orderBy('name')->get(['id', 'name']);
        return view('admin.floors.editor', compact('floor', 'categories'));
    }

    // ─── Shelf positions (batch) ──────────────────────────────────────────────

    public function updateShelfPositions(Request $request, FloorLayout $floor)
    {
        $request->validate([
            'shelves'               => 'required|array',
            'shelves.*.id'          => 'required|exists:shelves,id',
            'shelves.*.x_position'  => 'required|integer',
            'shelves.*.y_position'  => 'required|integer',
            'shelves.*.rotation'   => 'nullable|integer|between:-360,360',
        ]);

        foreach ($request->shelves as $shelfData) {
            $floor->shelves()->where('id', $shelfData['id'])->update([
                'x_position' => $shelfData['x_position'],
                'y_position' => $shelfData['y_position'],
                'rotation'   => $shelfData['rotation'] ?? 0,
            ]);
        }

        return response()->json(['status' => 'success', 'message' => 'Shelf locations updated!']);
    }

    // ─── Shelf CRUD ───────────────────────────────────────────────────────────

    public function storeShelf(Request $request, FloorLayout $floor)
    {
        // Normalize before validating so uniqueness check matches what we'll actually save
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('shelves')->where('floor_layout_id', $floor->id),
            ],
            'name'   => 'nullable|string|max:255',
            'width'  => 'nullable|integer|min:40|max:600',
            'height' => 'nullable|integer|min:20|max:400',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'exists:categories,id',
            'max_capacity' => 'nullable|integer|min:1',
            'shelves.*.rotation' => 'nullable|integer|between:-360,360',
        ]);

        $shelf = $floor->shelves()->create([
            'code'       => $request->code,
            'name'       => $request->name,
            'x_position' => 50,
            'y_position' => 50,
            'width'      => $request->input('width', 140),
            'height'     => $request->input('height', 70),
            'rotation'   => $request->input('rotation', 0),
            'category_ids' => $request->category_ids,
            'max_capacity' => $request->input('max_capacity', 50),
        ]);

        $shelf->load('sections.rows.books');

        return response()->json(['status' => 'success', 'shelf' => $shelf]);
    }

    public function updateShelf(Request $request, FloorLayout $floor, Shelf $shelf)
    {
        $this->authorizeShelf($floor, $shelf);

        if ($request->filled('code')) {
            $request->merge(['code' => strtoupper(trim($request->input('code')))]);
        }

        $request->validate([
            'code' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('shelves')
                    ->where('floor_layout_id', $floor->id)
                    ->ignore($shelf->id),
            ],
            'name'   => 'nullable|string|max:255',
            'width'  => 'nullable|integer|min:40|max:600',
            'height' => 'nullable|integer|min:20|max:400',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'exists:categories,id',
            'max_capacity' => 'nullable|integer|min:1',
            'shelves.*.rotation' => 'nullable|integer|between:-360,360',
        ]);

        $shelf->update(array_filter([
            'code'   => $request->filled('code') ? $request->code : null,
            'name'   => $request->name,
            'width'  => $request->width,
            'height' => $request->height,
            'rotation' => $request->rotation,
            'category_ids' => $request->has('category_ids') ? $request->category_ids : $shelf->category_ids,
            'max_capacity' => $request->max_capacity,
        ], fn ($v) => $v !== null));

        $shelf->load('sections.rows.books');

        return response()->json(['status' => 'success', 'shelf' => $shelf]);
    }

    public function destroyShelf(FloorLayout $floor, Shelf $shelf)
    {
        $this->authorizeShelf($floor, $shelf);

        DB::transaction(function () use ($shelf) {
            $sectionIds = $shelf->sections()->pluck('id');
            $rowIds = ShelfSectionRow::whereIn('shelf_section_id', $sectionIds)->pluck('id');
            Book::whereIn('shelf_section_row_id', $rowIds)
                ->update(['shelf_section_row_id' => null]);
            ShelfSectionRow::whereIn('shelf_section_id', $sectionIds)->delete();
            $shelf->sections()->delete();
            $shelf->delete();
        });

        return response()->json(['status' => 'success', 'message' => 'Shelf deleted.']);
    }

    // ─── Section Management ───────────────────────────────────────────────────

    public function saveSections(Request $request, FloorLayout $floor, Shelf $shelf)
    {
        $this->authorizeShelf($floor, $shelf);

        $request->validate([
            'sections'                 => 'required|array',
            'sections.*.id'            => 'nullable|integer|exists:shelf_sections,id',
            'sections.*.section_code'  => 'required|string|max:50',
            'sections.*.label'         => 'nullable|string|max:255',
            'sections.*.color'         => 'nullable|string|max:20',
            'sections.*.sort_order'    => 'nullable|integer',
            'sections.*.max_capacity'  => 'nullable|integer|min:1',
        ]);

        // Reject ids that don't belong to this shelf (prevents cross-shelf/PK collisions)
        $validIds = $shelf->sections()->pluck('id');
        foreach ($request->sections as $data) {
            if (!empty($data['id']) && !$validIds->contains($data['id'])) {
                abort(422, 'Invalid section id for this shelf.');
            }
        }

        // Reject duplicate section codes within the same payload
        $codes = collect($request->sections)
            ->pluck('section_code')
            ->map(fn ($c) => strtoupper(trim($c)));
        if ($codes->duplicates()->isNotEmpty()) {
            abort(422, 'Section codes must be unique within a shelf.');
        }

        DB::transaction(function () use ($shelf, $request) {
            $incomingIds = collect($request->sections)->pluck('id')->filter()->values();

            // Delete sections that were removed client-side
            $shelf->sections()->whereNotIn('id', $incomingIds)->get()->each(function ($section) {
                $rowIds = $section->rows()->pluck('id');
                Book::whereIn('shelf_section_row_id', $rowIds)
                    ->update(['shelf_section_row_id' => null]);
                $section->rows()->delete();
                $section->delete();
            });

            // Create/update the rest
            foreach ($request->sections as $index => $data) {
                $shelf->sections()->updateOrCreate(
                    ['id' => $data['id'] ?? null],
                    [
                        'section_code' => strtoupper(trim($data['section_code'])),
                        'label'        => $data['label'] ?? null,
                        'color'        => $data['color'] ?? '#3b82f6',
                        'sort_order'   => $data['sort_order'] ?? $index,
                        'max_capacity' => $data['max_capacity'] ?? 20,
                    ]
                );
            }
        });

        $shelf->load('sections.rows.books');

        return response()->json(['status' => 'success', 'shelf' => $shelf]);
    }

    // ─── Row Management ───────────────────────────────────────────────────────

    public function saveRows(Request $request, FloorLayout $floor, Shelf $shelf, ShelfSection $section)
    {
        $this->authorizeShelf($floor, $shelf);
        abort_if($section->shelf_id !== $shelf->id, 403, 'Section does not belong to this shelf.');

        $request->validate([
            'rows'                => 'required|array',
            'rows.*.id'           => 'nullable|integer|exists:shelf_section_rows,id',
            'rows.*.row_code'     => 'required|string|max:50',
            'rows.*.label'        => 'nullable|string|max:255',
            'rows.*.sort_order'   => 'nullable|integer',
            'rows.*.max_capacity' => 'nullable|integer|min:1',
        ]);

        // Validate row ids belong to this section
        $validIds = $section->rows()->pluck('id');
        foreach ($request->rows as $data) {
            if (!empty($data['id']) && !$validIds->contains($data['id'])) {
                abort(422, 'Invalid row id for this section.');
            }
        }

        DB::transaction(function () use ($section, $request) {
            $incomingIds = collect($request->rows)->pluck('id')->filter()->values();

            // Delete rows that were removed client-side
            $section->rows()->whereNotIn('id', $incomingIds)->get()->each(function ($row) {
                Book::where('shelf_section_row_id', $row->id)
                    ->update(['shelf_section_row_id' => null]);
                $row->delete();
            });

            // Create or update the rest
            foreach ($request->rows as $index => $data) {
                $section->rows()->updateOrCreate(
                    ['id' => $data['id'] ?? null],
                    [
                        'row_code'     => strtoupper(trim($data['row_code'])),
                        'label'        => $data['label'] ?? null,
                        'sort_order'   => $data['sort_order'] ?? $index,
                        'max_capacity' => $data['max_capacity'] ?? 20,
                    ]
                );
            }
        });

        $section->load('rows.books');

        return response()->json(['status' => 'success', 'section' => $section]);
    }

    public function destroyRow(FloorLayout $floor, Shelf $shelf, ShelfSection $section, ShelfSectionRow $row)
    {
        $this->authorizeShelf($floor, $shelf);
        abort_if($section->shelf_id !== $shelf->id, 403, 'Section does not belong to this shelf.');
        abort_if($row->shelf_section_id !== $section->id, 403, 'Row does not belong to this section.');

        DB::transaction(function () use ($row) {
            Book::where('shelf_section_row_id', $row->id)
                ->update(['shelf_section_row_id' => null]);
            $row->delete();
        });

        return response()->json(['status' => 'success', 'message' => 'Row deleted.']);
    }

    // ─── Private Helpers ──────────────────────────────────────────────────────

    private function authorizeShelf(FloorLayout $floor, Shelf $shelf): void
    {
        abort_if($shelf->floor_layout_id !== $floor->id, 403, 'Shelf does not belong to this floor.');
    }

    // ── Floor Object CRUD ──────────────────────────────────────────────────

    public function storeObject(Request $request, FloorLayout $floor)
    {
        $request->validate([
            'type'   => 'required|string|max:50',
            'label'  => 'nullable|string|max:100',
            'width'  => 'nullable|integer|min:20|max:600',
            'height' => 'nullable|integer|min:20|max:400',
            'color'  => 'nullable|string|max:20',
        ]);

        $object = $floor->objects()->create([
            'type'       => $request->type,
            'label'      => $request->label ?? ucfirst($request->type),
            'x_position' => 80,
            'y_position' => 80,
            'width'      => $request->input('width', 80),
            'height'     => $request->input('height', 60),
            'rotation'   => 0,
            'color'      => $request->color ?? null,
        ]);

        return response()->json(['status' => 'success', 'object' => $object]);
    }

    public function updateObjectPositions(Request $request, FloorLayout $floor)
    {
        $request->validate([
            'objects'            => 'required|array',
            'objects.*.id'       => 'required|exists:floor_objects,id',
            'objects.*.x_position' => 'required|integer',
            'objects.*.y_position' => 'required|integer',
            'objects.*.rotation' => 'nullable|integer',
        ]);

        foreach ($request->objects as $obj) {
            $floor->objects()->where('id', $obj['id'])->update([
                'x_position' => $obj['x_position'],
                'y_position' => $obj['y_position'],
                'rotation'   => $obj['rotation'] ?? 0,
            ]);
        }

        return response()->json(['status' => 'success', 'message' => 'Object positions saved.']);
    }

    public function destroyObject(FloorLayout $floor, FloorObject $object)
    {
        abort_if($object->floor_layout_id !== $floor->id, 403);
        $object->delete();
        return response()->json(['status' => 'success', 'message' => 'Object deleted.']);
    }
}