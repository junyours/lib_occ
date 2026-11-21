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
    select.f-input {
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235a7265' stroke-width='1.6' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
        padding-right: 34px;
        cursor: pointer;
    }
    /* Date input specific styling */
    input[type="date"].f-input {
        cursor: pointer;
        color: var(--charcoal);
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
    .action-btn.edit  { color: #2563eb; }
    .action-btn.edit:hover  { background: #eff6ff; color: #1d4ed8; }
    .action-btn.deactivate { color: #dc2626; }
    .action-btn.deactivate:hover { background: #fee2e2; color: #b91c1c; }

    /* Modal */
    .modal-overlay {
        position: fixed; inset: 0;
        background: rgba(0,0,0,0.35);
        z-index: 40;
        display: flex; align-items: center; justify-content: center;
    }
    .modal-box {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 20px 60px rgba(15,76,42,0.18);
        padding: 32px 28px;
        width: 100%;
        max-width: 400px;
        position: relative;
        z-index: 50;
        text-align: center;
    }
    .modal-icon {
        width: 52px; height: 52px;
        border-radius: 50%;
        background: #fee2e2;
        display: flex; align-items: center; justify-content: center;
        margin: 0 auto 16px;
        font-size: 1.2rem;
        color: #dc2626;
    }
    .modal-btn-cancel {
        background: var(--green-pale);
        color: var(--charcoal);
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 9px 20px;
        font-size: 0.85rem;
        font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer;
        transition: background .13s;
    }
    .modal-btn-cancel:hover { background: var(--green-light); }
    .modal-btn-danger {
        background: #dc2626;
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 9px 20px;
        font-size: 0.85rem;
        font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer;
        transition: background .13s;
    }
    .modal-btn-danger:hover { background: #b91c1c; }
</style>

<div x-data="{ showDeactivateModal: false, bookToDeactivate: null }">

    <!-- Page Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);margin:0;">Manage Collections</h1>
            <p style="color:var(--muted);font-size:0.85rem;margin-top:3px;">Manage your library's book collection.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.books.archive') }}" class="btn-ghost">
                <i class="fas fa-box-archive" style="font-size:0.8rem;"></i> Archive
            </a>
            {{-- ✅ Damaged Books button --}}
            <a href="{{ route('admin.damaged-books.index') }}" class="btn-ghost" style="border-color:#fecaca; color:#dc2626;">
                <i class="fas fa-book-medical" style="font-size:0.8rem;"></i> Damaged Books
            </a>
            <a href="{{ route('admin.books.create') }}" class="btn-primary">
                <i class="fas fa-plus" style="font-size:0.8rem;"></i> Add New Collections
            </a>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div style="background:#fff;border:1px solid var(--border);border-radius:16px;padding:18px 20px;margin-bottom:18px;box-shadow:0 1px 6px rgba(15,76,42,.04);">
        <form method="GET" action="{{ route('admin.books.index') }}"
              style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
            
            <!-- Search -->
            <div style="flex:1;min-width:200px;">
                <label style="display:block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">
                    Search
                </label>
                <div style="position:relative;">
                    <i class="fas fa-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:.78rem;pointer-events:none;"></i>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Title, author, ISBN, location…"
                           class="f-input" style="padding-left:34px;">
                </div>
            </div>

            <!-- Category -->
            <div style="min-width:160px;">
                <label style="display:block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">
                    Category
                </label>
                <select name="category_id" class="f-input">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Date Filter -->
            <div style="min-width:160px;">
                <label style="display:block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">
                    Date Added
                </label>
                <input type="date" name="date_added" value="{{ request('date_added') }}" class="f-input">
            </div>

            <!-- Actions -->
            <div style="display:flex;gap:10px;align-items:flex-end;">
                <button type="submit" class="btn-primary">
                    <i class="fas fa-filter" style="font-size:.76rem;"></i> Filter
                </button>

                <a href="{{ route('admin.books.index') }}" class="btn-ghost">
                    <i class="fas fa-rotate-left"></i> Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Books Table -->
    <div class="staff-card overflow-hidden">
        <table class="staff-table min-w-full">
            <thead>
                <tr>
                    <th class="text-left" style="border-radius:18px 0 0 0;">Title</th>
                    <th class="text-left">Quantity</th>
                    <th class="text-left">Date Added</th> {{-- ✅ Added Date Column --}}
                    <th class="text-left">Status</th>
                    <th class="text-left">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($books as $book)
                <tr>
                    <td>
                        <span style="font-weight:600;">{{ $book->title }}</span>
                    </td>
                    <td style="color:var(--muted);">{{ $book->available_copies }} / {{ $book->total_copies }}</td>
                    <td style="color:var(--muted); font-size:0.8rem;">
                        {{ $book->created_at ? $book->created_at->format('M d, Y') : '—' }}
                    </td>
                    <td>
                        @if($book->available_copies > 0)
                            <span class="badge-active"><i class="fas fa-circle" style="font-size:0.45rem;vertical-align:middle;margin-right:4px;"></i>Available</span>
                        @else
                            <span class="badge-inactive"><i class="fas fa-circle" style="font-size:0.45rem;vertical-align:middle;margin-right:4px;"></i>Borrowed</span>
                        @endif
                    </td>
                    <td>
                        <div class="flex items-center gap-1">
                            <a href="{{ route('admin.books.show', ['book' => $book, 'redirect' => request()->fullUrl()]) }}" class="action-btn view" title="View">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="{{ route('admin.books.edit', ['book' => $book, 'redirect' => request()->fullUrl()]) }}" class="action-btn edit" title="Edit">
                                <i class="fas fa-pen"></i>
                            </a>
                            @if($book->is_active)
                                <button type="button" class="action-btn deactivate" title="Deactivate"
                                        @click="bookToDeactivate = {{ $book->id }}; showDeactivateModal = true">
                                    <i class="fas fa-ban"></i>
                                </button>
                                <form id="deactivate-form-{{ $book->id }}"
                                      action="{{ route('admin.books.deactivate', $book) }}"
                                      method="POST" style="display:none;">
                                    @csrf @method('PUT')
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="text-align:center;padding:48px 20px;">
                        <div style="color:var(--muted);">
                            <i class="fas fa-book" style="font-size:2rem;opacity:.3;display:block;margin-bottom:12px;"></i>
                            <div style="font-weight:600;margin-bottom:4px;color:var(--charcoal);">No books found</div>
                            <div style="font-size:0.82rem;">
                                @if(request()->has('search') || request()->has('category_id') || request()->has('date_added'))
                                    <a href="{{ route('admin.books.index') }}" style="color:var(--green-mid);font-weight:600;text-decoration:none;">Clear filters →</a>
                                @else
                                    <a href="{{ route('admin.books.create') }}" style="color:var(--green-mid);font-weight:600;text-decoration:none;">Add your first book →</a>
                                @endif
                            </div>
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

    <!-- Deactivate Modal -->
    <div x-show="showDeactivateModal" x-cloak class="modal-overlay" @click.self="showDeactivateModal = false">
        <div class="modal-box">
            <div class="modal-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h3 style="font-weight:700;font-size:1rem;color:var(--charcoal);margin:0 0 8px;">Inactivate Book?</h3>
            <p style="font-size:0.84rem;color:var(--muted);margin:0 0 24px;line-height:1.6;">
                This book will be moved to the archive and won't appear in active listings. You can reactivate it at any time.
            </p>
            <div class="flex justify-center gap-3">
                <button type="button" class="modal-btn-cancel" @click="showDeactivateModal = false">Cancel</button>
                <button type="button" class="modal-btn-danger"
                        @click="document.getElementById('deactivate-form-' + bookToDeactivate).submit(); showDeactivateModal = false">
                    <i class="fas fa-ban mr-1" style="font-size:0.8rem;"></i> Inactivate
                </button>
            </div>
        </div>
    </div>

</div>

@endsection