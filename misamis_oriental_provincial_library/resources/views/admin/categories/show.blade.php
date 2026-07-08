@extends('layouts.admin')

@section('content')

<style>
    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--muted);
        text-decoration: none;
        font-size: 0.85rem;
        font-weight: 500;
        transition: color .15s;
    }
    .back-link:hover {
        color: var(--green-deep);
    }
    .category-badge {
        background: var(--green-light);
        border: 1px solid var(--border);
        border-radius: 99px;
        padding: 3px 14px;
        font-size: 0.75rem;
        font-weight: 700;
        color: var(--green-deep);
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .staff-card {
        background: #fff;
        border-radius: 18px;
        border: 1px solid var(--border);
        box-shadow: 0 1px 6px rgba(15,76,42,0.05);
    }
    .staff-table thead th {
        padding: 11px 20px;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: var(--muted);
        background: var(--green-pale);
        border-bottom: 1px solid var(--border);
        white-space: nowrap;
    }
    .staff-table tbody tr {
        border-bottom: 1px solid var(--border);
        transition: background .12s;
    }
    .staff-table tbody tr:last-child { border-bottom: none; }
    .staff-table tbody tr:hover { background: var(--green-pale); }
    .staff-table tbody td {
        padding: 13px 20px;
        font-size: 0.855rem;
        color: var(--charcoal);
        vertical-align: middle;
    }
    .badge-active {
        background: var(--green-light);
        color: var(--green-deep);
        border-radius: 99px;
        padding: 3px 11px;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.03em;
    }
    .badge-inactive {
        background: #fee2e2;
        color: #b91c1c;
        border-radius: 99px;
        padding: 3px 11px;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.03em;
    }
</style>

<!-- Page Header -->
<div class="flex items-center gap-4 mb-6">
    <a href="{{ route('admin.categories.index') }}" class="back-link">
        <i class="fas fa-arrow-left"></i> Back to Categories
    </a>
</div>

<div class="flex items-center gap-3 mb-6">
    <h1 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);margin:0;">{{ $category->name }}</h1>
    <span class="category-badge">
        <i class="fas fa-book" style="font-size:.66rem;"></i> {{ $books->total() }} books
    </span>
</div>

<!-- Books Table -->
<div class="staff-card overflow-hidden">
    <table class="staff-table min-w-full">
        <thead>
            <tr>
                <th class="text-left" style="border-radius:18px 0 0 0;">Book Title</th>
                <th class="text-left">Author</th>
                <th class="text-left">ISBN</th>
                <th class="text-left">Status</th>
                <th class="text-left">Date Added</th>
            </tr>
        </thead>
        <tbody>
            @forelse($books as $book)
            <tr>
                <td>
                    <span style="font-weight:600;">{{ $book->title }}</span>
                </td>
                <td style="color:var(--muted);">{{ $book->author }}</td>
                <td style="color:var(--muted);">{{ $book->isbn ?? '—' }}</td>
                <td>
                    @if($book->available_copies > 0)
                        <span class="badge-active"><i class="fas fa-circle" style="font-size:0.45rem;vertical-align:middle;margin-right:4px;"></i>Available</span>
                    @else
                        <span class="badge-inactive"><i class="fas fa-circle" style="font-size:0.45rem;vertical-align:middle;margin-right:4px;"></i>Borrowed</span>
                    @endif
                </td>
                <td style="color:var(--muted);">{{ $book->created_at->format('M d, Y') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="5" style="text-align:center;padding:48px 20px;">
                    <div style="color:var(--muted);">
                        <i class="fas fa-book-open" style="font-size:2rem;opacity:.3;display:block;margin-bottom:12px;"></i>
                        <div style="font-weight:600;margin-bottom:4px;color:var(--charcoal);">No books found</div>
                        <div style="font-size:0.82rem;">This category doesn't have any books yet.</div>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    @if($books->hasPages())
    <div style="padding:16px 20px;border-top:1px solid var(--border);">
        {{ $books->appends(request()->query())->links() }}
    </div>
    @endif
</div>

@endsection