@extends('layouts.admin')

@section('content')

<style>
    .staff-card {
        background: #fff;
        border-radius: 18px;
        border: 1px solid var(--border);
        box-shadow: 0 1px 6px rgba(15,76,42,0.05);
    }
    .f-input {
        border: 1.5px solid var(--border);
        border-radius: 10px;
        padding: 9px 14px;
        font-size: .86rem;
        font-family: 'DM Sans', sans-serif;
        color: var(--charcoal);
        background: var(--green-pale);
        outline: none;
        transition: border-color .15s, box-shadow .15s, background .15s;
        width: 100%;
        box-sizing: border-box;
    }
    .f-input:focus {
        border-color: var(--green-mid);
        box-shadow: 0 0 0 3px rgba(26,122,66,.10);
        background: #fff;
    }
    .btn-primary {
        background: var(--green-mid);
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 9px 20px;
        font-size: 0.85rem;
        font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: background .15s, box-shadow .15s;
    }
    .btn-primary:hover {
        background: var(--green-deep);
        box-shadow: 0 4px 12px rgba(15,76,42,0.18);
    }
    .btn-ghost {
        background: #fff;
        color: var(--muted);
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 9px 18px;
        font-size: 0.85rem;
        font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: background .15s;
    }
    .btn-ghost:hover {
        background: var(--green-pale);
        color: var(--green-deep);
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
        text-align: left;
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
    .badge-damaged {
        background: #fef3c7;
        color: #92400e;
        border-radius: 99px;
        padding: 3px 11px;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.03em;
    }
    .action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: none;
        cursor: pointer;
        font-size: 0.8rem;
        transition: background .13s, color .13s;
        text-decoration: none;
        background: transparent;
    }
    .action-btn.view  { color: var(--muted); }
    .action-btn.view:hover  { background: var(--green-light); color: var(--green-deep); }
</style>

<!-- Page Header -->
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);margin:0;">Damaged Books</h1>
        <p style="color:var(--muted);font-size:0.85rem;margin-top:3px;">Books reported as damaged across the library.</p>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.books.index') }}" class="btn-ghost">
            <i class="fas fa-arrow-left" style="font-size:0.8rem;"></i> Back to Collections
        </a>
    </div>
</div>

<!-- Flash Messages -->
@if(session('success'))
    <div style="background:#dcfce7;border:1px solid #bbf7d0;color:#1a7a42;padding:12px 16px;border-radius:10px;margin-bottom:16px;font-size:0.875rem;font-weight:500;">
        <i class="fas fa-check-circle" style="margin-right:6px;"></i>{{ session('success') }}
    </div>
@endif

<!-- Search Bar -->
<div style="background:#fff;border:1px solid var(--border);border-radius:16px;padding:18px 20px;margin-bottom:18px;box-shadow:0 1px 6px rgba(15,76,42,.04);">
    <form method="GET" action="{{ route('admin.damaged-books.index') }}"
          style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
        <div style="flex:1;min-width:200px;">
            <label style="display:block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">
                Search
            </label>
            <div style="position:relative;">
                <i class="fas fa-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:.78rem;pointer-events:none;"></i>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Book title or barcode…"
                       class="f-input" style="padding-left:34px;">
            </div>
        </div>
        <div style="display:flex;gap:10px;align-items:flex-end;">
            <button type="submit" class="btn-primary">
                <i class="fas fa-search" style="font-size:.76rem;"></i> Search
            </button>
            <a href="{{ route('admin.damaged-books.index') }}" class="btn-ghost">
                <i class="fas fa-rotate-left"></i> Reset
            </a>
        </div>
    </form>
</div>

<!-- Damaged Books Table -->
<div class="staff-card overflow-hidden">
    <table class="staff-table min-w-full" style="width:100%;border-collapse:collapse;">
        <thead>
            <tr>
                <th style="border-radius:18px 0 0 0;">Book Title</th>
                <th>Barcode</th>
                {{-- ✅ CHANGED: Damage Type → Borrower --}}
                <th>Borrower</th>
                <th>Damage Description</th>
                <th>Reported Date</th>
                <th>Reported By</th>
                <th>Status</th>
                <th style="border-radius:0 18px 0 0;text-align:center;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($damagedBooks as $item)
            <tr>
                <td>
                    <span style="font-weight:600;">{{ $item->book->title ?? '—' }}</span>
                </td>
                <td style="color:var(--muted);font-family:monospace;font-size:.78rem;">
                    {{ $item->copy->barcode ?? '—' }}
                </td>
                {{-- ✅ CHANGED: Borrower cell --}}
                <td>
                    @if($item->borrower_name)
                        <span style="display:inline-flex; align-items:center; gap:6px;">
                            <span style="width:24px;height:24px;border-radius:50%;background:#dcfce7;color:#0f4c2a;display:inline-flex;align-items:center;justify-content:center;font-size:.7rem;font-weight:700;flex-shrink:0;">
                                {{ strtoupper(substr($item->borrower_name, 0, 1)) }}
                            </span>
                            <span style="font-weight:600;">{{ $item->borrower_name }}</span>
                        </span>
                    @else
                        <span style="color:var(--muted);">—</span>
                    @endif
                </td>
                <td style="color:var(--muted);font-size:.82rem;max-width:240px;">
                    {{ \Illuminate\Support\Str::limit($item->description, 60) ?? '—' }}
                </td>
                <td style="color:var(--muted);font-size:.82rem;">
                    {{ $item->created_at ? $item->created_at->format('M d, Y') : '—' }}
                </td>
                <td style="font-size:.82rem;">
                    {{ $item->reporter->name ?? '—' }}
                </td>
                <td>
                    @if($item->status === 'pending')
                        <span class="badge-damaged">
                            <i class="fas fa-circle" style="font-size:0.45rem;vertical-align:middle;margin-right:4px;"></i>Damaged
                        </span>
                    @elseif($item->status === 'repaired')
                        <span style="background:#dcfce7;color:#1a7a42;border-radius:99px;padding:3px 11px;font-size:.72rem;font-weight:700;">
                            <i class="fas fa-circle" style="font-size:0.45rem;vertical-align:middle;margin-right:4px;"></i>Repaired
                        </span>
                    @else
                        <span style="background:#f1f5f9;color:#475569;border-radius:99px;padding:3px 11px;font-size:.72rem;font-weight:700;">
                            {{ ucfirst($item->status) }}
                        </span>
                    @endif
                </td>
                <td style="text-align:center;">
                    <div style="display:flex;align-items:center;justify-content:center;gap:4px;">
                        <a href="{{ route('admin.damaged-books.show', $item->id) }}" class="action-btn view" title="View Details">
                            <i class="fas fa-eye"></i>
                        </a>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align:center;padding:48px 20px;">
                    <div style="color:var(--muted);">
                        <i class="fas fa-book-medical" style="font-size:2rem;opacity:.3;display:block;margin-bottom:12px;"></i>
                        <div style="font-weight:600;margin-bottom:4px;color:var(--charcoal);">No damaged books found</div>
                        <div style="font-size:0.82rem;">Walay mga libro nga na-report nga damaged karon.</div>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    @if($damagedBooks->hasPages())
    <div style="padding:16px 20px;border-top:1px solid var(--border);">
        {{ $damagedBooks->appends(request()->query())->links() }}
    </div>
    @endif
</div>

@endsection