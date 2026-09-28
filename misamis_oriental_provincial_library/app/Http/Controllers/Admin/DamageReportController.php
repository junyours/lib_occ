<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DamageReport;
use App\Models\BookCopy;
use Illuminate\Http\Request;

class DamageReportController extends Controller
{
    public function index(Request $request)
    {
        $query = DamageReport::with(['book', 'copy', 'reporter'])
            ->where('status', '!=', 'resolved') // or any filter
            ->orderBy('created_at', 'desc');

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('book', function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%");
            })->orWhereHas('copy', function ($q) use ($search) {
                $q->where('barcode', 'like', "%{$search}%");
            });
        }

        $damagedBooks = $query->paginate(20);

        return view('admin.damaged-books.index', compact('damagedBooks'));
    }

    public function show(DamageReport $damageReport)
    {
        $damageReport->load(['book', 'copy', 'reporter']);
        return view('admin.damaged-books.show', compact('damageReport'));
    }

    public function update(Request $request, DamageReport $damageReport)
    {
        $validated = $request->validate([
            'damage_type' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'status'      => 'nullable|string|in:pending,repaired,disposed',
        ]);

        $damageReport->update($validated);

        return back()->with('success', 'Damage report updated successfully.');
    }
}