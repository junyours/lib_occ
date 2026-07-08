@extends('layouts.admin')

@section('content')
<div class="px-6 py-6">
    <div class="flex items-center gap-4 mb-6">
        <a href="{{ route('admin.loans.index') }}" class="text-gray-600 hover:text-gray-900">← Back</a>
        <h2 class="text-2xl font-bold text-gray-800">Edit Loan #{{ $loan->id }}</h2>
    </div>

    <div class="bg-white rounded-2xl shadow-sm p-6 max-w-2xl">
        <form action="{{ route('admin.loans.update', $loan) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="space-y-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Due Date</label>
                    <input type="date" name="due_date" value="{{ old('due_date', $loan->due_date->format('Y-m-d')) }}" class="w-full border border-gray-300 rounded-lg px-4 py-2" required>
                    @error('due_date') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full border border-gray-300 rounded-lg px-4 py-2">
                        <option value="borrowed" {{ $loan->status == 'borrowed' ? 'selected' : '' }}>Active</option>
                        <option value="overdue" {{ $loan->status == 'overdue' ? 'selected' : '' }}>Overdue</option>
                        <option value="returned" {{ $loan->status == 'returned' ? 'selected' : '' }}>Returned</option>
                    </select>
                    @error('status') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="flex justify-end gap-3">
                    <a href="{{ route('admin.loans.index') }}" class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700">Cancel</a>
                    <button type="submit" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700">Update Loan</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection