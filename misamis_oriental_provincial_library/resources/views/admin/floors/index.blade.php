@extends('layouts.admin')
@section('content')
<div class="px-6 py-6">
    <h2 class="text-2xl font-bold mb-6">Floor Layouts</h2>
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">Image</th><th class="px-4 py-3">Actions</th></tr>
            </thead>
            <tbody>
                @foreach($floors as $floor)
                <tr>
                    <td class="px-4 py-3">{{ $floor->name }}</td>
                    <td class="px-4 py-3">
                        @if($floor->background_image)
                            <img src="{{ asset('storage/' . $floor->background_image) }}" class="h-12 w-auto">
                        @else
                            <span class="text-gray-400">No image</span>
                        @endif
                    </td>
                    <td class="px-4 py-3"><a href="{{ route('admin.floors.edit', $floor) }}" class="text-blue-600">Edit</a></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection