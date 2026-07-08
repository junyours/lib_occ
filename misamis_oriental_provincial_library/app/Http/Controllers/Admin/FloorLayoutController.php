<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FloorLayout;
use Illuminate\Http\Request;

class FloorLayoutController extends Controller
{
    public function index()
    {
        $floors = FloorLayout::all();
        return view('admin.floors.index', compact('floors'));
    }

    public function edit(FloorLayout $floor)
    {
        return view('admin.floors.edit', compact('floor'));
    }

    public function update(Request $request, FloorLayout $floor)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'entrance_x' => 'required|integer',
            'entrance_y' => 'required|integer',
            'background_image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $floor->name = $request->name;
        $floor->entrance_x = $request->entrance_x;
        $floor->entrance_y = $request->entrance_y;

        if ($request->hasFile('background_image')) {
            $path = $request->file('background_image')->store('floor_images', 'public');
            $floor->background_image = $path;
        }

        $floor->save();

        return redirect()->route('admin.floors.index')->with('success', 'Floor updated.');
    }
}