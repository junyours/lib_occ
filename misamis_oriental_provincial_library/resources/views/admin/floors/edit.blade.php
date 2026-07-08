@extends('layouts.admin')
@section('content')
<div class="px-6 py-6 max-w-2xl">
    <h2 class="text-2xl font-bold mb-6">Edit Floor: {{ $floor->name }}</h2>
    <div class="bg-white rounded-2xl shadow-sm p-6">
        <form action="{{ route('admin.floors.update', $floor) }}" method="POST" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="mb-4">
                <label class="block text-sm font-medium">Floor Name</label>
                <input type="text" name="name" value="{{ old('name', $floor->name) }}" class="w-full border rounded-lg px-3 py-2" required>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium">Entrance X (px)</label>
                <input type="number" name="entrance_x" value="{{ old('entrance_x', $floor->entrance_x) }}" class="w-full border rounded-lg px-3 py-2" required>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium">Entrance Y (px)</label>
                <input type="number" name="entrance_y" value="{{ old('entrance_y', $floor->entrance_y) }}" class="w-full border rounded-lg px-3 py-2" required>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium">Background Image</label>
                @if($floor->background_image)
                    <div class="mb-2"><img src="{{ asset('storage/' . $floor->background_image) }}" class="h-32 w-auto border rounded"></div>
                @endif
                <input type="file" name="background_image" accept="image/*" class="w-full border rounded-lg px-3 py-2">
                <p class="text-xs text-gray-500 mt-1">Upload a new image (PNG/JPG) – keep same dimensions for coordinate consistency.</p>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg">Save Changes</button>
            </div>
        </form>
    </div>
</div>
@endsection