<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DamageReport;
use App\Models\BookCopy;
use Illuminate\Http\Request;
use Carbon\Carbon; // ✅ Gidugang para sa date filtering

class DamageReportController extends Controller
{
    public function index(Request $request)
    {
        $query = DamageReport::with(['book', 'copy', 'reporter'])
            ->where('status', '!=', 'resolved') // or any filter
            ->orderBy('created_at', 'desc');

        // 1. Search Filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->whereHas('book', function ($b) use ($search) {
                    $b->where('title', 'like', "%{$search}%");
                })->orWhereHas('copy', function ($c) use ($search) {
                    $c->where('barcode', 'like', "%{$search}%");
                });
            });
        }

        // 2. ✅ NEW: Daily and Weekly Date Filter
        if ($request->filled('report_date')) {
            $date = $request->report_date;
            $filterType = $request->input('filter_type', 'daily'); // Default sa 'daily'

            if ($filterType === 'daily') {
                // Daily: Exact nga adlaw
                $query->whereDate('created_at', $date);
            } elseif ($filterType === 'weekly') {
                // Weekly: Gikan Lunes hangtud Domingo niadtong semanaa
                $startOfWeek = Carbon::parse($date)->startOfWeek();
                $endOfWeek = Carbon::parse($date)->endOfWeek();
                $query->whereBetween('created_at', [$startOfWeek, $endOfWeek]);
            }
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